<?php

namespace IXP\Utils;

/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
 * All Rights Reserved.
 *
 * This file is part of IXP Manager.
 *
 * IXP Manager is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation, version v2.0 of the License.
 *
 * IXP Manager is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE.  See the GNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License v2.0
 * along with IXP Manager.  If not, see:
 *
 * http://www.gnu.org/licenses/gpl-2.0.html
 */
use Illuminate\Support\Collection;

use IXP\Models\User;

use IXP\Exceptions\MailingListException as Exception;

/**
 * Interface for mailing list management
 *
 * @author Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Http\Utils
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class MailingList
{
    /**
     * @var array-key Mailing list config key (from config/mailinglist.php)
     */
    private $key = null;

    /**
     * @var array Mailing list config (from config/mailinglist.php)
     */
    private $ml = null;

    /**
     * Constructor
     *
     * @param string    $listname The list name as defined as the array key in config/mailinglist.php
     *
     * @throws Exception
     */
    public function __construct( string $listname ) {
        if( !config( 'mailinglists.lists.' . $listname, false ) ) {
            throw new Exception('Mailing list name not defined in config/mailinglist.php');
        }

        $this->key = $listname;
        $this->ml  = config( 'mailinglists.lists.' . $listname );
    }


    /**
     * Get the users who chose on their profile to be (un)subscribed, to add them to or remove them from the mailing list.
     *
     * This does not include those who are only known to be (or not to be) a member from init(). They are stored as a
     * number rather than as text.
     *
     * All emails are validated, normalised to lowercase, duplicates removed and sorted alphabetically.
     *
     * @param bool $subscribed
     *
     * @return array<int, lowercase-string>
     */
    public function getSubscriberEmails( bool $subscribed = true ): array
    {
        $filteredUsers = collect();

        $users = User::whereJsonContains( 'prefs->mailinglist', [ $this->key => $subscribed ? "1" : "0" ] )
            ->orderBy('email')
            ->get('email');

        foreach( $users as $user ) {
            $email = strtolower( $user->email );
            if( !$filteredUsers->contains( $email ) && filter_var( $email, FILTER_VALIDATE_EMAIL ) !== false ) {
                $filteredUsers->add( $email );
            }
        }

        return $filteredUsers->toArray();
    }

    /**
     * Update the users' preferences to match the members of the mailing list.
     *
     * This is run when a mailing list is set up, and then before each synchronisation. It finds users who were a member
     * already, and people who joined or left in the mailing list manager itself. A choice that a user made on their
     * profile is kept until the list matches it.
     *
     * See documentation for full details: https://docs.ixpmanager.org/latest/features/mailing-lists/
     *
     * Returns an array with three arrays keyed as:
     *
     * - skipped: users whose preference already matched, or who are yet to be added to or removed from the list
     * - subscribed: users with a preference added to indicate they are subscribed
     * - unsubscribed: users with a preference added to indicate they are unsubscribed
     * - unknown: no matching user
     *
     * @param Collection<int, lowercase-string> $addresses Addresses to initialise IXP Manager user preferences with.
     *                       NB: ensure all addresses passed are normalised to lower case!
     *
     * @return array[]
     *
     * @psalm-return array{skipped: list<lowercase-string>, subscribed: list<lowercase-string>, unsubscribed: list<lowercase-string>, unknown: array}
     */
    public function init( Collection $addresses ): array
    {
        $skipped      = [];
        $subscribed   = [];
        $unsubscribed = [];
        $known        = [];

        $addresses = $addresses->filter();

        // The members could not be listed, or there are none. Don't record that everyone has left.
        if( $addresses->isEmpty() ) {
            return [ 'skipped' => [], 'subscribed' => [], 'unsubscribed' => [], 'unknown' => [] ];
        }

        foreach( User::all() as $u ) {
            $e        = strtolower( $u->email );
            $isMember = $addresses->contains( $e );

            if( $isMember ) {
                $known[] = $e;
            } else if( filter_var( $e, FILTER_VALIDATE_EMAIL ) === false ) {
                continue;
            }

            $prefs   = $u->prefs;
            $current = $prefs[ 'mailinglist' ][ $this->key ] ?? null;

            // The user chose this on their profile (it is text), and the list has not been updated yet
            if( is_string( $current ) && (bool)$current !== $isMember ) {
                $skipped[] = $e;
                continue;
            }

            if( $current !== null && (bool)$current === $isMember ) {
                $skipped[] = $e;
            } else if( $isMember ) {
                $subscribed[] = $e;
            } else {
                $unsubscribed[] = $e;
            }

            // A number, so that from now on this follows the list until the user makes another choice
            if( $current !== (int)$isMember ) {
                $prefs[ 'mailinglist' ][ $this->key ] = (int)$isMember;
                $u->prefs = $prefs;
                $u->save();
            }
        }

        return [
            'skipped'      => $skipped,
            'subscribed'   => $subscribed,
            'unsubscribed' => $unsubscribed,
            'unknown'      => $addresses->diff( $known )->values()->all(),
        ];
    }
}
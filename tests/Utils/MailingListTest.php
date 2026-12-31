<?php
/*
 * Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee.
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

declare(strict_types=1);

namespace Tests\Utils;

use IXP\Models\User;
use IXP\Utils\MailingList;
use Tests\TestCase;

/**
 * Users choose their subscriptions on their profile, but people can also join and leave in Mailman itself.
 *
 * sync() does what the script from `mailing-list:sync-script` does.
 */
class MailingListTest extends TestCase
{
    /** What the mailing list manager has. There is no user for the last one. */
    private array $members = [ 'imagine-custuser@example.com', 'heanet-custuser@example.com', 'someone-else@example.com' ];

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        config()->set( 'mailinglists', [ 'enabled' => true, 'lists' => [ 'members' => [ 'name' => 'Members' ], 'tech' => [ 'name' => 'Tech' ] ] ] );
    }

    public function testFirstSyncRecordsTheMembersAndChangesNoList(): void
    {
        $members = $this->members;
        $result  = $this->sync();

        $this->assertEqualsCanonicalizing( [ 'imagine-custuser@example.com', 'heanet-custuser@example.com' ], $result[ 'subscribed' ] );
        $this->assertEqualsCanonicalizing( [ 'imagine-custadmin@example.com', 'heanet-custadmin@example.com', 'joe@siep.com' ], $result[ 'unsubscribed' ] );
        $this->assertSame( [ 'someone-else@example.com' ], $result[ 'unknown' ] );
        $this->assertSubscribed( [ 'imcustuser', 'hecustuser' ] );
        $this->assertEqualsCanonicalizing( $members, $this->members );
    }

    public function testUserUnsubscribesAndAnotherSubscribes(): void
    {
        $this->sync();
        $this->choose( 'imcustuser', false );
        $this->choose( 'imcustadmin', true );

        for( $i = 0; $i < 3; $i++ ) {
            $this->sync();
            $this->assertMembers( [ 'heanet-custuser@example.com', 'imagine-custadmin@example.com', 'someone-else@example.com' ] );
            $this->assertSubscribed( [ 'hecustuser', 'imcustadmin' ] );
        }
    }

    public function testPeopleWhoJoinOrLeaveInMailman(): void
    {
        $this->sync();
        $this->members = [ 'imagine-custuser@example.com', 'imagine-custadmin@example.com', 'someone-else@example.com' ];

        for( $i = 0; $i < 2; $i++ ) {
            $this->sync();
            $this->assertMembers( [ 'imagine-custadmin@example.com', 'imagine-custuser@example.com', 'someone-else@example.com' ] );
            $this->assertSubscribed( [ 'imcustuser', 'imcustadmin' ] );
        }
    }

    /**
     * What they did last counts, even if they have made a choice on their profile before.
     */
    public function testUserChoosesAndThenJoinsOrLeavesInMailman(): void
    {
        $this->sync();
        $this->choose( 'imcustuser', false );
        $this->choose( 'imcustadmin', true );
        $this->sync();
        $this->sync();

        $this->members = [ 'imagine-custuser@example.com', 'heanet-custuser@example.com' ];
        for( $i = 0; $i < 2; $i++ ) {
            $this->sync();
            $this->assertMembers( [ 'heanet-custuser@example.com', 'imagine-custuser@example.com' ] );
            $this->assertSubscribed( [ 'imcustuser', 'hecustuser' ] );
        }
    }

    /**
     * If Mailman couldn't be updated, it is tried again.
     */
    public function testChoiceIsKeptUntilTheListMatches(): void
    {
        $this->sync();
        $this->choose( 'imcustuser', false );
        $this->choose( 'imcustadmin', true );
        for( $i = 0; $i < 2; $i++ ) {
            new MailingList( 'members' )->init( collect( $this->members ) );
            $this->assertSubscribed( [ 'hecustuser', 'imcustadmin' ] );
        }
        $this->sync();
        $this->assertMembers( [ 'heanet-custuser@example.com', 'imagine-custadmin@example.com', 'someone-else@example.com' ] );
    }

    /**
     * An address may be on a list before it has a user.
     */
    public function testNewUserWhoIsAlreadyAMember(): void
    {
        $this->sync();
        User::whereUsername( 'imcustadmin' )->update( [ 'email' => 'someone-else@example.com' ] );
        $this->forget( 'imcustadmin' );

        $this->sync();
        $this->assertSubscribed( [ 'imcustuser', 'hecustuser', 'imcustadmin' ] );
        $this->assertCount( 3, $this->members );
    }

    /**
     * Preferences that earlier versions stored must not add or remove people who made no choice.
     */
    public function testFirstSyncAfterUpgrading(): void
    {
        // recorded by init(), but they have since left, or joined, in Mailman
        $this->store( 'imcustadmin', 1 );
        $this->store( 'imcustuser', 0 );
        // chosen on their profile, and already so
        $this->store( 'hecustuser', '1' );
        $this->store( 'hecustadmin', '0' );
        // from the form of an associate member
        $this->store( 'travis', null );

        $members = $this->members;
        $this->sync();
        $this->assertEqualsCanonicalizing( $members, $this->members );
        $this->assertSubscribed( [ 'imcustuser', 'hecustuser' ] );
    }

    /**
     * If Mailman could not be asked, the script still runs init(), with nothing.
     */
    public function testNoMembersChangesNothing(): void
    {
        $this->sync();
        $this->choose( 'imcustuser', false );
        $before = User::orderBy( 'id' )->pluck( 'prefs' )->all();

        foreach( [ [], [ '' ] ] as $nothing ) {
            new MailingList( 'members' )->init( collect( $nothing ) );
            $this->assertEquals( $before, User::orderBy( 'id' )->pluck( 'prefs' )->all() );
        }
    }

    /**
     * People can have several users with the same email address.
     */
    public function testUsersWithTheSameEmail(): void
    {
        User::whereIn( 'username', [ 'imcustuser', 'hecustuser' ] )->update( [ 'email' => 'Same@example.com' ] );
        $this->members = [ 'same@example.com' ];

        $this->assertSame( [], $this->sync()[ 'unknown' ] );
        $this->assertSubscribed( [ 'imcustuser', 'hecustuser' ] );
        $this->assertMembers( [ 'same@example.com' ] );

        $this->choose( 'hecustuser', false );
        $this->sync();
        $this->sync();
        $this->assertMembers( [] );
    }

    public function testUsersWithoutAValidEmailAreSkipped(): void
    {
        User::whereUsername( 'travis' )->update( [ 'email' => 'none' ] );
        User::whereUsername( 'imcustuser' )->update( [ 'email' => '' ] );

        $this->sync();
        foreach( [ 'travis', 'imcustuser' ] as $username ) {
            $this->assertArrayNotHasKey( 'mailinglist', $this->user( $username )->prefs ?? [] );
        }
    }

    public function testOtherPreferencesAreKept(): void
    {
        $user = $this->user( 'imcustuser' );
        $user->prefs = [ 'notes' => [ 'global_notifs' => 'all' ], 'mailinglist' => [ 'tech' => '1' ] ];
        $user->save();
        $this->sync();

        $prefs = $user->refresh()->prefs;
        $this->assertSame( [ 'global_notifs' => 'all' ], $prefs[ 'notes' ] );
        $this->assertSame( '1', $prefs[ 'mailinglist' ][ 'tech' ] );
        $this->assertSubscribed( [ 'imcustuser', 'hecustuser' ] );
    }

    private function sync(): array
    {
        $list   = new MailingList( 'members' );
        $result = $list->init( collect( $this->members ) );

        $this->members = array_values( array_unique( [ ...$this->members, ...$list->getSubscriberEmails() ] ) );
        $this->members = array_values( array_diff( $this->members, $list->getSubscriberEmails( false ) ) );
        return $result;
    }

    /**
     * As the profile form does.
     */
    private function choose( string $username, bool $subscribed ): void
    {
        $this->actingAs( $this->user( $username ) )
            ->post( route( 'profile@update-mailing-lists' ), [ 'ml_members' => $subscribed ? '1' : '0', 'ml_tech' => '0' ] )
            ->assertRedirectToRoute( 'profile@edit' );
    }

    private function store( string $username, mixed $value ): void
    {
        $user = $this->user( $username );
        $user->prefs = [ 'mailinglist' => [ 'members' => $value ] ];
        $user->save();
    }

    private function forget( string $username ): void
    {
        $user = $this->user( $username );
        $user->prefs = [];
        $user->save();
    }

    private function user( string $username ): User
    {
        return User::whereUsername( $username )->firstOrFail();
    }

    private function assertMembers( array $emails ): void
    {
        $this->assertEqualsCanonicalizing( $emails, $this->members, 'Members of the list' );
    }

    private function assertSubscribed( array $usernames ): void
    {
        $shown = User::all()->filter( fn( User $u ): bool => (bool)( $u->prefs[ 'mailinglist' ][ 'members' ] ?? false ) )->pluck( 'username' )->all();
        $this->assertEqualsCanonicalizing( $usernames, $shown, 'Subscribed in IXP Manager' );
    }
}

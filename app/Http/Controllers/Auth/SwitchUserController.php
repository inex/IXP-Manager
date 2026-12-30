<?php

namespace IXP\Http\Controllers\Auth;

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

use Auth, Log;

use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;

use IXP\Http\Controllers\Controller;

use IXP\Models\{
    CustomerToUser,
    User
};

use IXP\Utils\View\Alert\{
    Alert,
    Container as AlertContainer
};

/**
 * SwitchUserController
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Http\Controllers\Auth
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class SwitchUserController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Allow to switch users
     *
     * @param CustomerToUser $c2u
     *
     * @return RedirectResponse
     */
    public function switch( CustomerToUser $c2u ): RedirectResponse
    {
        /** @var User $originalUser */
        $originalUser = Auth::getUser();
        if( !$originalUser->isSuperUser() ) {
            AlertContainer::push( "You are not allowed to switch users!", Alert::DANGER );
            return redirect()->to( "/" );
        }

        if( session()->exists( "switched_user_from" ) ) {
            AlertContainer::push( "You are already logged in as another user. If you want to login as someone else, switch back first.", Alert::DANGER );
            return redirect()->to( "/" );
        }

        $changeToUser = $c2u->user;

        if( $changeToUser->disabled ){
            AlertContainer::push( "You cannot login as this user", Alert::DANGER );
            return redirect( '/' );
        }

        session()->put( 'switched_user_from', Auth::id() );
        session()->put( 'switched_c2u_to', $c2u->id );
        session()->put( 'switched_customer_from', $changeToUser->custid );
        session()->put( 'redirect_after_switch_back', $this->sameOriginOrRoot( request()->headers->get( 'referer' ) ) );

        // Temporary change the default customer for the user
        $changeToUser->custid = $c2u->customer_id;
        $changeToUser->save();

        Auth::login( $changeToUser );

        Log::notice( $originalUser->username . '(' . $originalUser->name . ') logged as the user ' . $changeToUser->username . '(' . $changeToUser->name . ')' . ' for the customer ' . $changeToUser->customer->name  );
        AlertContainer::push( "You are now logged in as {$changeToUser->username} " . " (" . $changeToUser->name . ") for the " . config( 'ixp_fe.lang.customer.one' ) . ' ' . $changeToUser->customer->name, Alert::SUCCESS );
        return redirect( '/' );
    }

    /**
     * Allow to switch back users
     *
     * @return RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function switchBack(): \Illuminate\Routing\Redirector|RedirectResponse
    {
        if( !session()->exists( "switched_user_from" ) ) {
            AlertContainer::push( "You are not currently logged in as another user. You are logged in as: " . Auth::getUser()->username . "( " . Auth::getUser()->name . " )", Alert::DANGER );
            return redirect()->to( "/" );
        }

        $redirect = "/";

        if( !( $switchBackToUser = User::find( session()->get( "switched_user_from" ) ) ) ) {
            $this->logout( request() );
            return redirect()->to( "/" );
        }

        /** @var User $switchedTo */
        $switchedTo = Auth::getUser();

        // Get the previous default customer for the user. They may have been unlinked from either since.
        $cust = $switchedTo->customers()->find( session()->get( "switched_customer_from" ) )
            ?? CustomerToUser::find( session()->get( "switched_c2u_to" ) )?->customer;

        if( $cust ) {
            $switchedTo->custid = $cust->id;
            $switchedTo->save();
        }

        Auth::login( $switchBackToUser );

        session()->remove( "switched_user_from" );
        session()->remove( "switched_c2u_to" );
        session()->remove( "switched_customer_from" );

        Log::notice( $switchBackToUser->username . '(' . $switchBackToUser->name . ') switched back from user ' . $switchedTo->username . '(' . $switchedTo->name . ')' . ' for the customer ' . ( $cust->name ?? '[none]' )  );
        AlertContainer::push( "You are now logged in as {$switchBackToUser->username} " . "(" . Auth::getUser()->name . ") for the " . config( 'ixp_fe.lang.customer.one' ) . ' ' . $switchBackToUser->customer->name, Alert::SUCCESS );

        if( session()->exists( "redirect_after_switch_back" ) ) {
            // checked again here: sessions started before the check was added may hold any URL
            $redirect = $this->sameOriginOrRoot( session()->get( "redirect_after_switch_back" ) );
            session()->remove( "redirect_after_switch_back" );
        }

        return redirect( $redirect );
    }

    /**
     * Only allow redirecting back to a page on this application.
     *
     * The prefix check includes the trailing slash so that a host like
     * https://ixp.example.attacker.com cannot pass as https://ixp.example.
     *
     * @param mixed $url
     *
     * @return string $url if it is on this application, otherwise "/"
     */
    private function sameOriginOrRoot( mixed $url ): string
    {
        if( !is_string( $url ) ) {
            return '/';
        }

        $base = url( '/' );

        if( $url === $base || str_starts_with( $url, $base . '/' ) ) {
            return $url;
        }

        return '/';
    }
}
<?php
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

declare(strict_types=1);

namespace IXP\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use IXP\Models\CustomerToUser;
use IXP\Models\User;
use IXP\Utils\View\Alert\Alert;
use IXP\Utils\View\Alert\Container as AlertContainer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: Ensure authentication
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yannr Robin <yann@islandbridgenetworks.ie>
 */
class Authenticate
{
    /**
     * The Guard implementation.
     *
     * @var Guard
     */
    protected $auth;

    /**
     * Create a new filter instance.
     *
     * @param  Guard  $auth
     *
     * @return void
     */
    public function __construct( Guard $auth )
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param   Request     $r
     * @param   Closure     $next
     *
     * @return Response
     */
    public function handle( Request $r, Closure $next ): Response
    {
        if( $this->auth->guest() ) {
            if( $r->ajax() ) {
                return response('Unauthorized.', 401);
            }
            return redirect()->guest(route( "login@showForm" ) );
        }

        /** @var User $us */
        $us = Auth::user();

        // Check if use has at least one customer linked, if not logout
        if( !$us->custid || !CustomerToUser::where( [ 'user_id' => Auth::id()  ] )->where( [ 'customer_id' => $us->custid ] )->first() ){
            Auth::logout();
            return redirect()->guest( route( "login@showForm" ) );
        }

        // Check if user is disabled
        if( $us->disabled ){
            Auth::logout();
            AlertContainer::push( 'Your account is disabled.', Alert::DANGER );
            return redirect()->guest( route( "login@showForm" ) );
        }

        // Check if default customer is disabled
        if( $us->customer()->active()->notDeleted()->doesntExist() ){
            Auth::logout();
            return redirect()->guest( route( "login@showForm" ) );
        }

        return $next( $r );
    }
}
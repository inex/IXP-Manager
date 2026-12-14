<?php
/*
 * Copyright (C) 2009 - 2020 Internet Neutral Exchange Association Company Limited By Guarantee.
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use IXP\Utils\View\Alert\{Alert, Container as AlertContainer};
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: Ensure the controller has not been disabled
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 */
class ControllerEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param   Request     $r
     * @param   Closure     $next
     * @return  Response
     */
    public function handle( Request $r, Closure $next ): Response
    {
        // not everything belongs here (Closure routes)
        if( Route::currentRouteAction() === null || !str_contains( Route::currentRouteAction(), '@' ) ) {
            return $next( $r );
        }

        // get the class and method that has been called:
        [ $controller, $method ] = explode('@', Route::currentRouteAction() );

        // reformat controller name to exclude 'IXP\Http\Controllers' and then replace remaining '\' with -
        if( str_starts_with( $controller, 'IXP\\Http\\Controllers' ) ) {
            $controller = substr( $controller, 21 );
        } else if( str_starts_with( $controller, '\\IXP\\Http\\Controllers' ) ) {
            $controller = substr( $controller, 22 );
        }

        if( str_ends_with( $controller, 'Controller' ) ) {
            $controller = substr( $controller, 0, -10 );
        }

        $bits = explode( '\\', $controller );

        $name = '';
        foreach( $bits as $b ) {
            if( $b === '' ) {
                continue;
            }

            $name .= Str::kebab( strtolower( $b ) ) . '-';
        }
        $name = substr( $name, 0, -1 );

        $enabled = true;

        // is the controller enabled?
        if( config( 'ixp_fe.frontend.disabled.' . $name, false ) ) {
            $enabled = false;
        } else if( str_starts_with( $controller, 'ConsoleServer' ) && config( 'ixp_fe.frontend.disabled.console-server-connection', false ) ) {
            dump('here');
            $enabled = false;
        }

        if( !$enabled ) {
            AlertContainer::push(  "This controller has been disabled (see: config/ixp_fe.php).", Alert::DANGER );
            return redirect( '' );
        }

        return $next( $r );
    }
}
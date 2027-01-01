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

namespace IXP\Http\Controllers\Api\V4;

use Cache;

use Illuminate\Support\Facades\Auth;
use IXP\Models\Asn;
use IXP\Services\PeeringDb;
use Illuminate\Http\{Request,Response};

use IXP\Utils\Whois\{
    Whois,
    WhoisHost,
};

/**
 * WhoisController
 *
 * @author     Barry O'Donovan  <barry@islandbridgenetworks.ie>
 * @author     Yann Robin       <yann@islandbridgenetworks.ie>
 */
class WhoisController extends Controller
{
    /**
     * API call to do a Whois looking on an AS number
     *
     * @param string    $asn The AS number
     *
     * @return Response
     */
    public function asn( string $asn ): Response
    {
        $asn = Asn::where( 'asn', '=', $asn )->first();
        if ( $asn === null ) {
            // (resources/js/lookups.js shows the second one as it is)
            $message = Asn::exists() ? 'ASN not found in store' : 'The list of AS numbers is empty. It is updated every week'
                . ( Auth::user()?->isSuperUser() ? ', or now with: php artisan utils:asn-update' : '.' );

            return response( $message, 404 )
                ->header( 'Content-Type', 'text/plain' );
        }

        $contents  = "Number  : $asn->asn\n";
        $contents .= "Name    : $asn->name\n";
        $contents .= "Class:  : $asn->class\n";
        $contents .= "Country : $asn->country_code\n";
        return response( $contents, 200 )
            ->header( 'Content-Type', 'text/plain' );
    }

    /**
     * API call to do a Whois looking on a prefix
     *
     * @param Whois         $whois  A whois instance
     * @param string        $prefix The IP address element of the prefix
     * @param string|null   $mask   The mask length
     *
     * @return Response
     */
    public function prefix( #[WhoisHost('prefix')] Whois $whois, string $prefix, ?string $mask = null ): Response
    {
        if( ( $prefix = filter_var( $prefix, FILTER_VALIDATE_IP ) ) === false ) {
            abort( 400, 'Invalid prefix' );
        }

        if( $mask !== null ) {
            $maskMax = filter_var( $prefix, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ? 32 : 128;
            if( ( $mask = filter_var( $mask, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 0, 'max_range' => $maskMax ] ] ) ) === false ) {
                abort( 400, 'Invalid mask' );
            }
        }

        // Don't append slash unless we're sending the mask also
        $response = Cache::remember( 'api-v4-whois-prefix-' . $prefix . '-' . $mask, config('ixp_api.whois.cache_ttl'),
            fn() => $whois->whois( $prefix . ( $mask === null ? "" : "/$mask" ) )
        );

        return response( $response, 200 )->header('Content-Type', 'text/plain');
    }
}

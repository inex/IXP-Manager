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

namespace IXP\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use IPTools\IP;
use IPTools\Network;
use Override;

/**
 * Validates acceptable inputs to the IP address delete-by-network feature.
 * Accepts plain IP addresses, or CIDR notation (where the mask is within sane bounds)
 */
class NetworkForDelete implements ValidationRule
{
    #[Override]
    public function validate( string $attribute, mixed $value, Closure $fail ): void
    {
        if( !is_string($value) || trim( $value ) === '' ) {
            return;
        }

        $netblock   = trim( htmlspecialchars( $value ) );
        $pieces     = explode( '/', $netblock );

        // $pieces[ 0 ] => IP address, if exist $pieces[ 1 ] => subnet
        if( !filter_var( $pieces[ 0 ], FILTER_VALIDATE_IP ) ) {
            $fail('The IP address format is invalid' );
            return;
        }

        $ip = new IP( $pieces[ 0 ] );

        if( $ip->getVersion() === 'IPv4' ) {
            if( !isset( $pieces[ 1 ] ) ) {
                $pieces[ 1 ] = 32;
            }
            if( false === filter_var( $pieces[ 1 ], FILTER_VALIDATE_INT ) || $pieces[ 1 ] < 24 || $pieces[ 1 ] > 32 ) {
                $fail( 'The subnet size is invalid. For IPv4, it must be an integer between between 24 and 32 inclusive.' );
                return;
            }
        } else {
            if( !isset( $pieces[ 1 ] ) ) {
                $pieces[ 1 ] = 128;
            }
            if( false === filter_var( $pieces[ 1 ], FILTER_VALIDATE_INT ) || $pieces[ 1 ] < 120 || $pieces[ 1 ] > 128 ) {
                $fail('The subnet size is invalid. For IPv6, it must be an integer between between 120 and 128 inclusive.' );
                return;
            }
        }

        $network = Network::parse( $netblock );

        if( !str_ends_with( $pieces[ 0 ], '::0' ) && $network->getFirstIP() != $pieces[ 0 ] ) {
            $fail('The network you have specified above does not start at the correct IP address. '
                . 'While it is technically valid, we require it to be set correctly to avoid unintentional errors. '
                . 'In this instance, the correct starting address would be: <code>' . $network->getFirstIP() . '</code>.' );
        }
    }
}
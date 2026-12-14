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

namespace IXP\Utils;

/**
 * CidrParser is a util class for extracting the network and mask from a CIDR string.
 * The function currently does not validate the IP, or the mask against what is allowed for that IP.
 */
final readonly class CidrParser
{
    public function parse( mixed $value ): ?array
    {
        if ( !is_string( $value ) ) {
            return null;
        }

        if( !strpos( $value, '/' ) ) {
            return null;
        }

        $parts = explode( '/', $value );

        if( sizeof( $parts ) !== 2 ) {
            return null;
        }

        if( !ctype_digit( $parts[1] ) ) {
            return null;
        }

        return [ $parts[0], (int) $parts[1] ];
    }
}
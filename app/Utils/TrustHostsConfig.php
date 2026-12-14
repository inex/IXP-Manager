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

use IXP\Exceptions\Utils\TrustHostsConfigurationException;

/**
 * This class loads a list of anchored trusted host regexes to be used with the TrustHosts middleware.
 */
final class TrustHostsConfig
{
    /**
     * @return list<string> anchored regex patterns for Request::setTrustedHosts()
     * @throws TrustHostsConfigurationException
     */
    public function hosts(): array
    {
        $hosts = [];

        /** @var mixed $appUrl */
        $appUrl = config('app.url');

        // If APP_URL is a valid URL, trust its host
        if( is_string( $appUrl ) && is_string( $appHost = parse_url( $appUrl, PHP_URL_HOST ) ) && $appHost !== '' ) {
            $hosts[] = $this->canonicalizeHost( rtrim( strtolower( $appHost ), '.' ), 'APP_URL' );
        }

        // Extract any other trusted hosts from the config file.
        /** @var mixed $raw */
        $raw = config( 'trusthosts.hosts' );

        if( is_string( $raw ) ) {
            foreach( explode( ',', $raw ) as $host ) {
                $host = rtrim( strtolower( trim( $host ) ), '.' );
                if( $host === '' ) {
                    continue;
                }

                $hosts[] = $this->canonicalizeHost( $host, "TRUSTED_HOSTS" );
            }
        }

        // Format trusted hosts as exact match regexes for use with Request::setTrustedHosts
        return array_map( fn( string $h ): string => '^' . preg_quote( $h ) . '$', array_values( array_unique( $hosts ) ) );
    }

    /**
     * @throws TrustHostsConfigurationException
     */
    private function canonicalizeHost( string $host, string $settingSource ) : string
    {
        $baseForIpv6 = ( str_starts_with( $host, '[' ) && str_ends_with( $host, ']' ) ) ? substr( $host, 1, -1 ) : $host;

        if( filter_var( $baseForIpv6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) !== false ) {
            // RFC 9110 - IPv6 addresses in Host are wrapped with []. Canonicalise the IP and wrap in brackets for comparison.
            return '[' . inet_ntop( inet_pton( $baseForIpv6 ) ) . ']';
        }

        if( filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) === false
            && filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) === false ) {
            throw new TrustHostsConfigurationException( "Invalid host in {$settingSource}: {$host}" );
        }

        return $host;
    }
}
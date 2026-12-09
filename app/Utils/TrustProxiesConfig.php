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

use IXP\Exceptions\Utils\TrustProxiesConfigurationException;
use Symfony\Component\HttpFoundation\Request;

final readonly class TrustProxiesConfig
{
    public function __construct(
        private CidrParser $cidrParser
    ) {}

    /**
     * Return the configured trusted headers as a bitmask of Symfony request header bits
     * @throws TrustProxiesConfigurationException
     */
    public function headers(): int
    {
        /** @var mixed $raw */
        $raw = config( 'trustproxies.headers' );

        // Eliminate nulls, bools, or empty strings
        if ( !is_string( $raw ) || trim( $raw ) === '' ) {
            return 0;
        }

        // Extract header string into an array - trimmed of whitespace, all lower case characters, no empty strings
        $headers = array_values( array_filter(
            array_map(
                fn(string $v): string => strtolower( trim( $v ) ),
                explode( ",", $raw )
            ),
            fn( string $v ): bool => $v !== ''
        ) );

        // Convert array to bitmask
        return $this->getHeadersBitMaskFromList( $headers );
    }

    /**
     * Process an array of header names into a bitmask of Symfony request header bits
     * @throws TrustProxiesConfigurationException
     */
    public function getHeadersBitMaskFromList( array $headers ): int
    {
        $mask = 0;

        foreach ( $headers as $header ) {
            $value = match( $header ) {
                'forwarded' => Request::HEADER_FORWARDED,
                'for'       => Request::HEADER_X_FORWARDED_FOR,
                'host'      => Request::HEADER_X_FORWARDED_HOST,
                'proto'     => Request::HEADER_X_FORWARDED_PROTO,
                'port'      => Request::HEADER_X_FORWARDED_PORT,
                'prefix'    => Request::HEADER_X_FORWARDED_PREFIX,
                default     => throw new TrustProxiesConfigurationException("Unknown header in trusted proxies header configuration: " . $header),
            };

            $mask |= $value;
        }

        if ( $this->isForwardedMixedWithOtherHeaders( $mask ) ) {
            throw new TrustProxiesConfigurationException("Cannot mix 'forwarded' setting with other headers");
        }

        return $mask;
    }

    public function isForwardedMixedWithOtherHeaders( int $mask ): bool
    {
        // Cannot set HEADER_FORWARDED along with any bit which is NOT HEADER_FORWARDED
        return ( $mask & Request::HEADER_FORWARDED ) !== 0 && ( $mask & ~Request::HEADER_FORWARDED ) !== 0;
    }

    /**
     * @return list<string>|string|null
     * @throws TrustProxiesConfigurationException
     */
    public function proxies(): array|string|null
    {
        /** @var mixed $raw */
        $raw = config('trustproxies.proxies');
        // Eliminate nulls, bools, or empty strings
        if ( !is_string( $raw ) || trim( $raw ) === '' ) {
            if( config( 'trustedproxy.proxies' ) !== null ) {
                throw new TrustProxiesConfigurationException(
                    "config/trustedproxy.php is no longer supported. Move its proxies to TRUSTED_PROXIES (and set TRUSTED_HEADERS) in .env, then delete the file."
                );
            }

            return null;
        }

        if( trim( $raw ) === '*' ) {
            return trim( $raw );
        }

        // Extract IP + CIDR string into an array - trimmed of whitespace, no empty strings
        $proxies = array_values( array_filter(
            array_map(
                fn(string $v): string => trim( $v ),
                explode( ",", $raw )
            ),
            fn( string $v ): bool => $v !== ''
        ) );

        if (count($proxies) === 0) {
            return null;
        }

        $this->validateProxiesListEntries($proxies);

        return $proxies;
    }

    /**
     * Ensures list of proxies only contains valid entries - a CIDR network or an IP address
     * @throws TrustProxiesConfigurationException
     */
    private function validateProxiesListEntries( array $proxies ): void
    {
        foreach( $proxies as $proxy ) {
            match ($proxy) {
                '*'           => throw new TrustProxiesConfigurationException( "Cannot use wildcard proxy inside a list" ),
                '**'          => throw new TrustProxiesConfigurationException( "'**' is not accepted. For a chain of proxies list their address or subnets instead." ),
                'REMOTE_ADDR' => throw new TrustProxiesConfigurationException( "REMOTE_ADDR is not accepted. List the proxy's address or subnet instead." ),
                default       => null,
            };

            if( str_contains( $proxy, '/' )) {
                // Proxy entry is in CIDR format - validate the format, the IP address and the network mask.
                // Note: CIDR parser just performs basic destructuring, IP validation needs to be performed separately
                $cidr = $this->cidrParser->parse( $proxy );
                if( null === $cidr ) {
                    throw new TrustProxiesConfigurationException( "Proxy network has invalid CIDR format: {$proxy}" );
                }

                [ $network, $mask ] = $cidr;
                if ($mask === 0) { // cidr format ensures not negative, 0 ruled out here. masks are now >= 1
                    throw new TrustProxiesConfigurationException( "Proxy network {$proxy} found with mask /0 - use wildcard * if you mean to trust all networks" );
                }

                [ 'filter_flag' => $ipFilter, 'mask_max' => $maskMax, 'protocol' => $protocol ] = $this->getIpValidationContext( $network );

                if( false === filter_var( $network, FILTER_VALIDATE_IP, $ipFilter ) ) {
                    throw new TrustProxiesConfigurationException( "Proxy network has invalid IPv{$protocol} network: {$proxy}");
                }
                if( $mask > $maskMax ) {
                    throw new TrustProxiesConfigurationException( "Proxy network has invalid IPv{$protocol} mask: {$proxy}" );
                }
            } else {
                // Treat it as an IP address
                [ 'filter_flag' => $ipFilter, 'protocol' => $protocol ] = $this->getIpValidationContext( $proxy );

                if( filter_var( $proxy, FILTER_VALIDATE_IP, $ipFilter ) === false ) {
                    throw new TrustProxiesConfigurationException( "Proxy entry is not an IP address or CIDR network: " . $proxy );
                }
            }
        }
    }

    /**
     * Return a context array to validate the provided IP
     * @psalm-return array{'filter_flag': int, 'mask_max': 32|128, protocol: 4|6}
     */
    private function getIpValidationContext( string $ip ): array
    {
        if (str_contains($ip, ":")) {
            return [ 'filter_flag' => FILTER_FLAG_IPV6, 'mask_max' => 128, 'protocol' => 6 ];
        } else {
            return [ 'filter_flag' => FILTER_FLAG_IPV4, 'mask_max' => 32,  'protocol' => 4 ];
        }
    }
}
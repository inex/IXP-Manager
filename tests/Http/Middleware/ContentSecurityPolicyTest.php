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

namespace Tests\Http\Middleware;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    public function testEnforcedByDefault(): void
    {
        $policy = $this->policy( $page = $this->get( '/login' )->assertOk()->assertHeaderMissing( 'Content-Security-Policy-Report-Only' ) );

        $this->assertSame( "'self'", $policy[ 'default-src' ] );
        $this->assertSame( "'self'", $policy[ 'form-action' ] );
        $this->assertSame( "'self'", $policy[ 'base-uri' ] );
        $this->assertSame( "'self'", $policy[ 'frame-ancestors' ] );
        $this->assertSame( "'none'", $policy[ 'object-src' ] );

        // only ours, and nothing that would allow one that someone put in a page
        $this->assertMatchesRegularExpression( "/^'self' 'nonce-\w{40}'$/", $policy[ 'script-src' ] );
        $this->assertNotSame( $policy[ 'script-src' ], $this->policy( $this->get( '/login' ) )[ 'script-src' ], 'It is different each time' );

        // also for a page that does not exist
        $this->get( '/no-such-page' )->assertNotFound()->assertHeader( 'Content-Security-Policy' );
    }

    public function testReportAndOff(): void
    {
        config()->set( 'ixp.content_security_policy.mode', 'report' );
        $this->get( '/login' )->assertHeader( 'Content-Security-Policy-Report-Only' )->assertHeaderMissing( 'Content-Security-Policy' );

        config()->set( 'ixp.content_security_policy.mode', 'off' );
        $this->get( '/login' )->assertHeaderMissing( 'Content-Security-Policy-Report-Only' )->assertHeaderMissing( 'Content-Security-Policy' );
    }

    /**
     * @return array<string, array{string, string}> what is configured, and what of it is allowed
     */
    public static function sources(): array
    {
        return [
            'none'             => [ '', '' ],
            'sites'            => [ 'https://stats.example.com, https://*.example.net:8443/js/', ' https://stats.example.com https://*.example.net:8443/js/' ],
            'hash'             => [ "'sha256-AbC+/123='", " 'sha256-AbC+/123='" ],
            'not the rest'     => [ "https://a.example.com; object-src * 'unsafe-eval' *", '' ],
            'one of them'      => [ "'unsafe-inline' https://a.example.com", ' https://a.example.com' ],
        ];
    }

    #[DataProvider( 'sources' )]
    public function testExtraSources( string $configured, string $allowed ): void
    {
        config()->set( 'ixp.content_security_policy.extra_sources', $configured );
        $policy = $this->policy( $this->get( '/login' ) );

        $this->assertMatchesRegularExpression( "#^'self' 'nonce-\w{40}'" . preg_quote( $allowed, '#' ) . '$#', $policy[ 'script-src' ] );
        $this->assertSame( "'self'" . $allowed, $policy[ 'connect-src' ] );
        $this->assertSame( "'none'", $policy[ 'object-src' ] );
    }

    public function testNotForOtherContent(): void
    {
        $this->get( route( 'ixf-member-export' ) )->assertOk()->assertHeaderMissing( 'Content-Security-Policy' );
    }

    /**
     * @return array<string, string>
     */
    private function policy( \Illuminate\Testing\TestResponse $page ): array
    {
        $policy = [];
        foreach( explode( '; ', (string)$page->headers->get( 'Content-Security-Policy' ) ) as $directive ) {
            [ $name, $sources ] = explode( ' ', $directive, 2 );
            $policy[ $name ]    = $sources;
        }

        return $policy;
    }
}

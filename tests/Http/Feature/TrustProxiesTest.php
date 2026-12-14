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

namespace Tests\Http\Feature;

use IXP\Models\ApiKey;
use IXP\Models\CustomerToUser;
use IXP\Models\UserRememberToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Tests\Trait\SetsTrustedProxy;

class TrustProxiesTest extends TestCase
{
    use SetsTrustedProxy;

    /**
     * Data provider with configuration and expected outcome for requests involving trusted proxies
     */
    public static function dataProviderRecordsIp(): array
    {
        return [
            'through trusted proxy' => [
                'trustedProxies' => '10.10.10.10', 'trustedHeaders' => 'for', 'xForwardedFor' => '42.42.42.42', 'remoteAddr' => '10.10.10.10', 'expectIp' => '42.42.42.42',
            ],
            'spoofed ip' => [
                'trustedProxies' => null, 'trustedHeaders' => null, 'xForwardedFor' => '66.66.66.66', 'remoteAddr' => '42.42.42.42', 'expectIp' => '42.42.42.42',
            ]
        ];
    }

    /**
     * This test checks that IXP Manager api key middleware correctly records the incoming client IP address based on how trusted proxies are configured.
     */
    #[DataProvider('dataProviderRecordsIp')]
    public function testApiKeyUsageRecordsCorrectIp(?string $trustedProxies, ?string $trustedHeaders, string $xForwardedFor, string $remoteAddr, string $expectIp): void
    {
        $this->defineTrustedProxies($trustedProxies)
            ->defineTrustedHeaders($trustedHeaders);

        $this->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
            ->withHeader('X-Forwarded-For', $xForwardedFor)
            ->withHeader('X-IXP-Manager-API-Key', self::API_KEY_SUPERUSER)
            ->get('/api/v4/test')
            ->assertOk()
        ;

        $this->assertDatabaseHas(ApiKey::class, [
            'user_id' => 1,
            'last_seen_from' => $expectIp,
        ]);
    }


    /**
     * This test checks that IXP Manager login correctly records the incoming client IP address based on how trusted proxies are configured.
     */
    #[DataProvider('dataProviderRecordsIp')]
    public function testWebLoginRecordsCorrectIp(?string $trustedProxies, ?string $trustedHeaders, string $xForwardedFor, string $remoteAddr, string $expectIp): void
    {
        $this->defineTrustedProxies($trustedProxies)
            ->defineTrustedHeaders($trustedHeaders);

        $this->withServerVariables( ['REMOTE_ADDR' => $remoteAddr] )
            ->withHeader('X-Forwarded-For', $xForwardedFor)
            ->post( '/login', [
                'username' => 'travis',
                'password' => 'travisci',
            ] )
            ->assertRedirect( '/' )
        ;

        $this->assertDatabaseHas(CustomerToUser::class, [
            'user_id' => 1,
            'last_login_from' => $expectIp,
        ]);
    }

    /**
     * This test checks that IXP Manager login with remember me correctly records the incoming client IP address based on how trusted proxies are configured.
     */
    #[DataProvider('dataProviderRecordsIp')]
    public function testRememberMeSavesCorrectIp(?string $trustedProxies, ?string $trustedHeaders, string $xForwardedFor, string $remoteAddr, string $expectIp): void
    {
        $this->defineTrustedProxies($trustedProxies)
            ->defineTrustedHeaders($trustedHeaders);

        $this->withServerVariables( ['REMOTE_ADDR' => $remoteAddr] )
            ->withHeader('X-Forwarded-For', $xForwardedFor)
            ->post( '/login', [
                'username' => 'travis',
                'password' => 'travisci',
                'remember' => '1',
            ] )
            ->assertRedirect( '/' )
        ;

        $this->assertDatabaseHas(UserRememberToken::class, [
            'user_id' => 1,
            'ip' => $expectIp,
        ]);
    }


    /**
     * Data provider with configuration and expected outcome for requests involving trusted proxies
     */
    public static function dataProviderTrustSchema(): array
    {
        return [
            'uses configured trusted header' => [
                'trustedProxies' => '10.10.10.10', 'trustedHeaders' => 'for,proto,port', 'requestUrl' => 'http://ixp.com/profile', 'expectRedirect' => 'https://ixp.com/login',
            ],
            'untrusted headers' => [
                'trustedProxies' => null, 'trustedHeaders' => null, 'requestUrl' => 'http://ixp.com:8000/profile', 'expectRedirect' => 'http://ixp.com:8000/login',
            ]
        ];
    }

    /**
     * Tests that configuration has the desired effect regarding trusting x-forwarded-proto/port headers
     */
    #[DataProvider('dataProviderTrustSchema')]
    public function testConfigurationWithRedirectScheme(mixed $trustedProxies, mixed $trustedHeaders, string $requestUrl, string $expectRedirect): void
    {
        $this->defineTrustedProxies($trustedProxies)
            ->defineTrustedHeaders($trustedHeaders);

        $this->withServerVariables( [ 'REMOTE_ADDR' => '10.10.10.10' ] )
            ->withHeaders( [ 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => 443 ] )
            ->get( $requestUrl )
            ->assertRedirect( $expectRedirect );
    }
}
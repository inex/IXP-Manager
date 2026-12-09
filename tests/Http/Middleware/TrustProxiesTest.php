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

use Illuminate\Support\Facades\Route;
use IXP\Exceptions\Utils\TrustProxiesConfigurationException;
use IXP\Http\Requests\Request;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    #[Override]
    public function setUp(): void
    {
        parent::setUp();

        // Define a test route we can use to test the request.
        Route::get('/_test/request-info', function () {
            return response()->json([
                'ip' => request()->ip(),
                'ips' => request()->ips(),
                'scheme' => request()->getScheme(),
                'port' => request()->getPort(),
                'host' => request()->host(),
                'url' => url('/'),
            ]);
        } );
    }

    #[Override]
    public function tearDown(): void
    {
        // Trusted Proxies/Hosts must be reset after each test as they're static.
        Request::setTrustedProxies([], 0);
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    public static function dataProviderMiddleware(): array
    {
        return [
            'not configured' => [ // Not configured, XFF and proto sent
                'config' => [
                    'trustproxies.proxies' => null,
                    'trustproxies.headers' => null,
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '10.10.10.10',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port' => '999',
                ],
                'asserted' => [
                    'ip' => '10.9.9.9',
                    'scheme' => 'http',
                    'port' => '8000',
                    'url' => 'http://127.0.0.1:8000'
                ],
            ],
            'configured' => [ // Trusted IP, trusting for,proto,port
                'config' => [
                    'trustproxies.proxies' => '10.9.9.9',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '10.10.10.10',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port' => 443,
                ],
                'asserted' => [
                    'ip' => '10.10.10.10',
                    'scheme' => 'https',
                    'url' => 'https://127.0.0.1'
                ],
            ],
            'REMOTE_ADDR not trusted' => [ // REMOTE_ADDR not trusted - no forwarded headers used
                'config' => [
                    'trustproxies.proxies' => '10.1.1.1,10.2.2.2',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '10.10.10.10',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port' => 443,
                ],
                'asserted' => [
                    'ip' => '10.9.9.9',
                    'scheme' => 'http',
                    'port' => 8000,
                    'url' => 'http://127.0.0.1:8000'
                ],
            ],
            'REMOTE_ADDR in trusted CIDR' => [ // REMOTE_ADDR trusted, contained in CIDR, trust headers
                'config' => [
                    'trustproxies.proxies' => '10.9.9.0/24',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.128',
                ],
                'headers' => [
                    'X-Forwarded-For' => '10.10.10.10',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port' => 443,
                ],
                'asserted' => [
                    'ip' => '10.10.10.10',
                    'scheme' => 'https',
                    'port' => 443,
                    'url' => 'https://127.0.0.1'
                ],
            ],
            'Trusted proxy, XFF forged, real' => [ // Take real as client IP as it's the first untrusted IP
                'config' => [
                    'trustproxies.proxies' => '10.9.9.9',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42, 10.10.10.10',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port' => 443,
                ],
                'asserted' => [
                    'ip' => '10.10.10.10',
                    'scheme' => 'https',
                    'port' => 443,
                    'url' => 'https://127.0.0.1'
                ],
            ],
            'Chain with both hops listed' => [ // Two trusted proxies, so one real ip, one proxy ip. real ip is used.
                'config' => [
                    'trustproxies.proxies' => '127.0.0.1,10.9.9.0/24',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '127.0.0.1',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42, 10.9.9.9',
                ],
                'asserted' => [
                    'ip' => '42.42.42.42',
                    'scheme' => 'http',
                    'port' => 8000,
                    'url' => 'http://127.0.0.1:8000'
                ],
            ],
            'Chain with the inner hop missing' => [ // Forgot to trust 10.9.9.9 so it's treated as the client ip
                'config' => [
                    'trustproxies.proxies' => '127.0.0.1',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '127.0.0.1',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42, 10.9.9.9',
                ],
                'asserted' => [
                    'ip' => '10.9.9.9',
                    'scheme' => 'http',
                    'port' => 8000,
                    'url' => 'http://127.0.0.1:8000',
                ],
            ],
            '*, XFF is client + proxy' => [ // * trusts a single hop, so client is correctly reported
                'config' => [
                    'trustproxies.proxies' => '*',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42, 10.9.9.9',
                ],
                'asserted' => [
                    'ip' => '42.42.42.42',
                    'scheme' => 'http',
                    'port' => 8000,
                    'url' => 'http://127.0.0.1:8000'
                ],
            ],
            'host not trusted, X-Forwarded-Host sent' => [ // We don't trust X-Forwarded-Host, so we continue using ixp.com as Host
                'request_url' => 'http://ixp.com/_test/request-info',
                'config' => [
                    'trustproxies.proxies' => '*',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42',
                    'X-Forwarded-Host' => 'evil.ixp',
                ],
                'asserted' => [
                    'ip' => '42.42.42.42',
                    'scheme' => 'http',
                    'port' => 80,
                    'host' => 'ixp.com',
                ],
            ],
            'port not trusted, X-Forwarded-Port sent' => [ // We don't trust X-Forwarded-Port, so we continue using 80
                'request_url' => 'http://ixp.com/_test/request-info',
                'config' => [
                    'trustproxies.proxies' => '*',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'X-Forwarded-For' => '42.42.42.42',
                    'X-Forwarded-Port' => 443,
                ],
                'asserted' => [
                    'ip' => '42.42.42.42',
                    'scheme' => 'http',
                    'port' => 80,
                    'host' => 'ixp.com',
                ],
            ],
            'forwarded mode, RFC7239 header' => [ // we trust everything set in this header
                'config' => [
                    'trustproxies.proxies' => '10.9.9.9',
                    'trustproxies.headers' => 'forwarded',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '10.9.9.9',
                ],
                'headers' => [
                    'Forwarded' => 'for=42.42.42.42;proto=https;host=ixp.com:1234',
                ],
                'asserted' => [
                    'ip' => '42.42.42.42',
                    'scheme' => 'https',
                    'port' => 1234,
                    'host' => 'ixp.com',
                ],
            ],
            'configured ipv6 ip' => [ // Trusted IP, trusting for - use forwarded ipv6 ip
                'config' => [
                    'trustproxies.proxies' => '::1',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '::1',
                ],
                'headers' => [
                    'X-Forwarded-For' => '2001:424:6666::8a2e:370:2',
                ],
                'asserted' => [
                    'ip' => '2001:424:6666::8a2e:370:2',
                ],
            ],
            'REMOTE_ADDR in trusted IPv6 CIDR' => [ // IPv6 proxy inside trusted /64, IPv6 client taken from XFF
                'config' => [
                    'trustproxies.proxies' => '2001:db8:10::/64',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '2001:db8:10::5',
                ],
                'headers' => [
                    'X-Forwarded-For'   => '2001:db8:beef::23',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port'  => 443,
                ],
                'asserted' => [
                    'ip'     => '2001:db8:beef::23',
                    'scheme' => 'https',
                    'url'    => 'https://127.0.0.1',
                ],
            ],
            'REMOTE_ADDR outside trusted IPv6 CIDR' => [ // next /64 over, not trusted - forwarded headers ignored
                'config' => [
                    'trustproxies.proxies' => '2001:db8:10::/64',
                    'trustproxies.headers' => 'for,proto,port',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '2001:db8:11::5',
                ],
                'headers' => [
                    'X-Forwarded-For'   => '2001:db8:beef::23',
                    'X-Forwarded-Proto' => 'https',
                    'X-Forwarded-Port'  => 443,
                ],
                'asserted' => [
                    'ip'     => '2001:db8:11::5',
                    'scheme' => 'http',
                ],
            ],
            'mixed family chain' => [ // IPv4 load balancer subnet in front of nginx on ::1, IPv6 client
                'config' => [
                    'trustproxies.proxies' => '10.9.9.0/24,::1',
                    'trustproxies.headers' => 'for',
                ],
                'server_variables' => [
                    'REMOTE_ADDR' => '::1',
                ],
                'headers' => [
                    'X-Forwarded-For' => '2001:db8:beef::23, 10.9.9.9',
                ],
                'asserted' => [
                    'ip' => '2001:db8:beef::23',
                ],
            ],
        ];
    }

    #[DataProvider('dataProviderMiddleware')]
    public function testMiddleware(array $config, array $server_variables, array $headers, array $asserted, ?string $request_url = null): void
    {
        config()->set( $config );

        $this
            ->withServerVariables($server_variables)
            ->withHeaders($headers);

        if (!is_null($request_url)) {
            $request = $this->get($request_url);
        } else {
            $request = $this->get('/_test/request-info');
        }

        $request->assertJson($asserted);
    }

    public static function dataProviderConfigErrors(): array
    {
        return [
            'no config and legacy config file' => [ // fail HARD when we see the old config file and no new config
                'config' => [
                    'trustproxies.proxies' => null,
                    'trustproxies.headers' => null,
                    'trustedproxy.proxies' => []
                ],
                'exception_message' => 'config/trustedproxy.php is no longer supported. Move its proxies to TRUSTED_PROXIES (and set TRUSTED_HEADERS) in .env, then delete the file.',
            ],
            'invalid proxy throws on request' => [ // misconfiguration - no valid proxy at all
                'config' => [
                    'trustproxies.proxies' => '10_',
                    'trustproxies.headers' => null,
                ],
                'exception_message' => 'Proxy entry is not an IP address or CIDR network: 10_',
            ],
            'invalid header throws on request' => [ // misconfiguration - no valid proxy at all
                'config' => [
                    'trustproxies.proxies' => '127.0.0.1',
                    'trustproxies.headers' => 'wot',
                ],
                'exception_message' => 'Unknown header in trusted proxies header configuration: wot',
            ],
        ];
    }

    #[DataProvider('dataProviderConfigErrors')]
    public function testInvalidSetup( array $config, string $exception_message): void
    {
        config()->set($config);

        $this->withoutExceptionHandling();

        $this->expectException(TrustProxiesConfigurationException::class);
        $this->expectExceptionMessage($exception_message);

        $this->get('/_test/request-info');
    }
}
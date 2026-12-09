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

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use IXP\Exceptions\Utils\TrustHostsConfigurationException;
use IXP\Http\Requests\Request;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrustHostsTest extends TestCase
{
    #[Override]
    public function setUp(): void
    {
        parent::setUp();

        // TrustHosts is only active when env is not local and not testing. Set this default then.
        $this->app['env'] = 'production';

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
            'host is app.url' => [ // A request where host matches APP_URL, which is always set
                'request_url' => 'https://ixp.com/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => null,
                    'app.url' => 'https://ixp.com',
                ],
                'status' => 200,
            ],
            'host is in list' => [ // Host matches domain in TRUSTED_HOSTS, allowed
                'request_url' => 'https://ixp.com/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => 'ixp.com',
                    'app.url' => 'http://127.0.0.1',
                ],
                'status' => 200,
            ],
            'unknown host' => [ // unknown host - rejected
                'request_url' => 'http://unknown.com/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => 'ixp.com',
                    'app.url' => 'http://127.0.0.1',
                ],
                'status' => 400,
            ],
            'request host as uppercase' => [ // uppercase request host - matches anyway
                'request_url' => 'http://IXP.COM/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => null,
                    'app.url' => 'http://ixp.com',
                ],
                'status' => 200,
            ],
            'request host with a port' => [ // request host has a port - matches anyway
                'request_url' => 'http://ixp.com:8000/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => null,
                    'app.url' => 'http://ixp.com',
                ],
                'status' => 200,
            ],
            'local env and unknown host' => [ // host check isn't performed when env is local
                'request_url' => 'http://unknown.com/_test/request-info',
                'config' => [
                    'trusthosts.hosts' => 'ixp.com',
                    'app.url' => 'http://127.0.0.1',
                ],
                'status' => 200,
                'env' => 'local',
            ],
            'trusted forwarded host' => [ // Host is the backend name, but the trusted proxy forwards a trusted host
                'request_url' => 'http://backend.internal/_test/request-info',
                'config' => [
                    'trustproxies.proxies' => '127.0.0.1',
                    'trustproxies.headers' => 'host',
                    'trusthosts.hosts'     => 'ixp.com',
                    'app.url'              => 'http://ixp.com',
                ],
                'headers' => [ 'X-Forwarded-Host' => 'ixp.com' ],
                'status' => 200,
            ],
            'untrusted forwarded host' => [ // Real Host is trusted, but the forwarded host the app will use is not
                'request_url' => 'http://ixp.com/_test/request-info',
                'config' => [
                    'trustproxies.proxies' => '127.0.0.1',
                    'trustproxies.headers' => 'host',
                    'trusthosts.hosts'     => 'ixp.com',
                    'app.url'              => 'http://ixp.com',
                ],
                'headers' => [ 'X-Forwarded-Host' => 'evil.example' ],
                'status' => 400,
            ],
        ];
    }

    #[DataProvider('dataProviderMiddleware')]
    public function testMiddleware(array $config, int $status, ?array $headers = [], ?string $request_url = null, string $env = 'production' ): void
    {
        config()->set( $config );

        $this->app['env'] = $env;

        Exceptions::fake();

        $request = $this
            ->withHeaders($headers)
            ->get( $request_url );

        $request->assertStatus($status);

        Exceptions::assertNothingReported();
    }

    public static function dataProviderConfigErrors(): array
    {
        return [
            'no usable APP_URL host and no TRUSTED_HOSTS' => [
                'config' => [
                    'app.url' => null,
                    'trusthosts.hosts' => null,
                ],
                'exception_message' => 'No trusted hosts configured - set a valid APP_URL or TRUSTED_HOSTS',
            ],
            'invalid app.url' => [
                'config' => [
                    'app.url' => '_',
                    'trusthosts.hosts' => null,
                ],
                'exception_message' => 'No trusted hosts configured - set a valid APP_URL or TRUSTED_HOSTS',
            ],
            'invalid trusted host' => [
                'config' => [
                    'app.url' => 'http://127.0.0.1:8000',
                    'trusthosts.hosts' => '_',
                ],
                'exception_message' => 'Invalid host in TRUSTED_HOSTS: _',
            ],
        ];
    }

    #[DataProvider('dataProviderConfigErrors')]
    public function testBadSetup(array $config, string $exception_message): void
    {
        config()->set($config);

        $this->withoutExceptionHandling();

        $this->expectException(TrustHostsConfigurationException::class);
        $this->expectExceptionMessage($exception_message);

        $this->get('/_test/request-info');
    }
}
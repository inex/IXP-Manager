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

namespace Tests\Utils;

use IXP\Exceptions\Utils\TrustProxiesConfigurationException;
use IXP\Utils\CidrParser;
use IXP\Utils\TrustProxiesConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Tests\TestCase;
use Tests\Trait\SetsTrustedProxy;

class TrustProxiesConfigTest extends TestCase
{
    use SetsTrustedProxy;

    private const array NON_RFC7239_HEADERS = [
        Request::HEADER_X_FORWARDED_FOR, Request::HEADER_X_FORWARDED_HOST, Request::HEADER_X_FORWARDED_PROTO,
        Request::HEADER_X_FORWARDED_PORT, Request::HEADER_X_FORWARDED_PREFIX,
    ];

    public function testThrowsIfOnlyOldConfiguration(): void
    {
        $config = new TrustProxiesConfig(new CidrParser());

        $this->defineTrustedProxies(null);
        $this->defineOldStyleConfiguration();

        $this->expectException(TrustProxiesConfigurationException::class);
        $this->expectExceptionMessage( "config/trustedproxy.php is no longer supported. Move its proxies to TRUSTED_PROXIES (and set TRUSTED_HEADERS) in .env, then delete the file." );
        $config->proxies();
    }

    public function testHeaders(): void
    {
        $config = new TrustProxiesConfig(new CidrParser());

        $this->defineTrustedHeaders('');
        $this->assertEquals(0, $config->headers());

        $this->defineTrustedHeaders([]);
        $this->assertEquals(0, $config->headers());

        $this->defineTrustedHeaders('forwarded');
        $this->assertEquals(Request::HEADER_FORWARDED, $config->headers());

        $this->defineTrustedHeaders('for,host,proto,port,prefix');
        $this->assertEquals(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PREFIX, $config->headers());

        // slightly mangled input for tests save - uppercase, whitespace, extra separators
        $this->defineTrustedHeaders(' for, host ,proto ,PORT,prefix,,');
        $this->assertEquals(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PREFIX, $config->headers());
    }

    public static function dataProviderInvalidHeaders(): array
    {
        return [
            'forwarded+host' => ['list' => 'forwarded,host', 'message' => "Cannot mix 'forwarded' setting with other headers"],
            'host+forwarded' => ['list' => 'host,forwarded', 'message' => "Cannot mix 'forwarded' setting with other headers"],
            'unknown'        => ['list' => 'unknown', 'message' => 'Unknown header in trusted proxies header configuration'],
        ];
    }

    #[DataProvider('dataProviderInvalidHeaders')]
    public function testInvalidHeaders(string $list, string $message): void
    {
        $config = new TrustProxiesConfig(new CidrParser());
        $this->defineTrustedHeaders($list);

        $this->expectException(TrustProxiesConfigurationException::class);
        $this->expectExceptionMessage($message);

        $config->headers();
    }

    public function testLegacyFileWithConfigDoesntThrow(): void
    {
        $config = new TrustProxiesConfig(new CidrParser());

        // have config, have legacy file, doesn't throw
        $this->defineTrustedProxies('12.12.12.12,44.44.44.44');
        $this->defineOldStyleConfiguration();

        $this->assertEquals(['12.12.12.12', '44.44.44.44'], $config->proxies());

        // have NO config, have legacy file, throws
        $this->defineTrustedProxies(null);
        $this->defineOldStyleConfiguration();
        $this->expectException(TrustProxiesConfigurationException::class);
        $this->expectExceptionMessage('config/trustedproxy.php is no longer supported. Move its proxies to TRUSTED_PROXIES (and set TRUSTED_HEADERS) in .env, then delete the file.');
        $config->proxies();
    }

    public function testIsForwardedMixedWithOtherHeaders(): void
    {
        $config = new TrustProxiesConfig(new CidrParser());
        $this->assertFalse($config->isForwardedMixedWithOtherHeaders(0));
        $this->assertFalse($config->isForwardedMixedWithOtherHeaders(Request::HEADER_FORWARDED));

        foreach (self::NON_RFC7239_HEADERS as $header) {
            $this->assertFalse($config->isForwardedMixedWithOtherHeaders($header));
            $this->assertTrue($config->isForwardedMixedWithOtherHeaders(Request::HEADER_FORWARDED | $header));
        }
    }

    public function testProxies(): void
    {
        $config = new TrustProxiesConfig(new CidrParser());

        // null proxy list, empty string, or no values in list all result in null
        $this->defineTrustedProxies(null);
        $this->assertNull($config->proxies());

        $this->defineTrustedProxies('');
        $this->assertNull($config->proxies());

        $this->defineTrustedProxies(',');
        $this->assertNull($config->proxies());

        $this->defineTrustedProxies('*');
        $this->assertEquals('*', $config->proxies());

        $this->defineTrustedProxies('12.12.12.12,44.44.44.44');
        $this->assertEquals(['12.12.12.12', '44.44.44.44'], $config->proxies());

        $this->defineTrustedProxies('2001:999:8888::8a2e:370:1,2001:424:6666::8a2e:370:2');
        $this->assertEquals(['2001:999:8888::8a2e:370:1','2001:424:6666::8a2e:370:2'], $config->proxies());

        $this->defineTrustedProxies('12.12.12.12,2001:424:6666::8a2e:370:2');
        $this->assertEquals(['12.12.12.12','2001:424:6666::8a2e:370:2'], $config->proxies());

        $this->defineTrustedProxies('12.12.12.12/24,2001:424:6666::8a2e:370:2/64');
        $this->assertEquals(['12.12.12.12/24','2001:424:6666::8a2e:370:2/64'], $config->proxies());

        // test some non-canonical input - uppercase in ipv6, extra separators, space around entries
        $this->defineTrustedProxies('12.12.12.12/24,  2001:424:6666::8A2E:370:2/64  ,,');
        $this->assertEquals(['12.12.12.12/24','2001:424:6666::8A2E:370:2/64'], $config->proxies());

        // whitespace around *
        $this->defineTrustedProxies('   * ');
        $this->assertEquals('*', $config->proxies());

        // won't throw if old config file exists when we actually have new config
        $this->defineOldStyleConfiguration()
            ->defineTrustedProxies('12.12.12.12/24,  2001:424:6666::8A2E:370:2/64  ,,')
            ->assertEquals(['12.12.12.12/24','2001:424:6666::8A2E:370:2/64'], $config->proxies());

    }

    public static function dataProviderInvalidProxyList(): array
    {
        return [
            'wildcard in list'     => ['list' => '*,', 'message' => 'Cannot use wildcard proxy inside a list'],
            'dbl wildcard in list' => ['list' => '**,', 'message' => "'**' is not accepted. For a chain of proxies list their address or subnets instead."],
            'remote addr '         => ['list' => 'REMOTE_ADDR,', 'message' => "REMOTE_ADDR is not accepted. List the proxy's address or subnet instead."],
            'double wildcard'      => ['list' => '**', 'message' => "'**' is not accepted. For a chain of proxies list their address or subnets instead."],
            'invalid cidr slash'   => ['list' => 'a//2', 'message' => 'Proxy network has invalid CIDR format: a//2'],
            'invalid cidr mask '   => ['list' => '12.12.12.12/-1', 'message' => 'Proxy network has invalid CIDR format: 12.12.12.12/-1'],
            'mask 0'               => ['list' => '12.12.12.12/0', 'message' => 'Proxy network 12.12.12.12/0 found with mask /0 - use wildcard * if you mean to trust all networks'],
            'invalid cidr ipv4'    => ['list' => '1a.12.12.12/24', 'message' => 'Proxy network has invalid IPv4 network: 1a.12.12.12/24'],
            'invalid cidr ipv6'    => ['list' => '2zzz:424:6666::8A2E:370:2/64', 'message' => 'Proxy network has invalid IPv6 network: 2zzz:424:6666::8A2E:370:2/64'],
            'invalid cidr maskv4'  => ['list' => '12.12.12.12/33', 'message' => 'Proxy network has invalid IPv4 mask: 12.12.12.12/33'],
            'invalid cidr maskv6'  => ['list' => '2002:424:6666::8A2E:370:2/129', 'message' => 'Proxy network has invalid IPv6 mask: 2002:424:6666::8A2E:370:2/129'],
            'invalid ipv4'         => ['list' => '12.a.12.12', 'message' => 'Proxy entry is not an IP address or CIDR network: 12.a.12.12'],
            'invalid ipv6'         => ['list' => '2001:zz::1', 'message' => 'Proxy entry is not an IP address or CIDR network: 2001:zz::1'],
            'hostname as proxy'    => ['list' => 'proxy.ixp.local', 'message' => 'Proxy entry is not an IP address or CIDR network: proxy.ixp.local'],
        ];
    }

    #[DataProvider('dataProviderInvalidProxyList')]
    public function testInvalidProxyConfiguration(string $list, string $message): void
    {
        $config = new TrustProxiesConfig(new CidrParser());

        $this->defineTrustedProxies($list);
        $this->expectException(TrustProxiesConfigurationException::class);
        $this->expectExceptionMessage($message);
        $config->proxies();
    }

    private function defineOldStyleConfiguration(): self
    {
        config()->set('trustedproxy.proxies', '*');
        return $this;
    }
}
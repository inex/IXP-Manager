<?php

namespace Tests\Utils;

use IXP\Exceptions\Utils\TrustHostsConfigurationException;
use IXP\Utils\TrustHostsConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrustHostsConfigTest extends TestCase
{
    public function testUsesAppUrl(): void
    {
        $config = new TrustHostsConfig();

        $this->trustHosts( null );

        // regular domain
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$'], $config->hosts());

        // domain with prefix
        $this->appUrl('http://ixp.local/ixp');
        $this->assertEquals(['^ixp\.local$'], $config->hosts());

        // domain with trailing dot
        $this->appUrl('http://ixp.local./ixp');
        $this->assertEquals(['^ixp\.local$'], $config->hosts());

        // ip with port
        $this->appUrl('http://127.0.0.1:8000');
        $this->assertEquals(['^127\.0\.0\.1$'], $config->hosts());

        // ipv6 ip
        $this->appUrl('http://[2001:db8::1]/');
        $this->assertEquals(['^\[2001\:db8\:\:1\]$'], $config->hosts());
    }

    public function testHostsConfiguration(): void
    {
        $config = new TrustHostsConfig();

        // trusthosts config supplements app url with hosts
        $this->trustHosts( 'www.ixp.local,www.ixpixie.local' );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^www\.ixp\.local$', '^www\.ixpixie\.local$'], $config->hosts());

        // trusthosts config supplements app url with ips
        $this->trustHosts( '10.0.2.2,10.10.1.1' );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^10\.0\.2\.2$', '^10\.10\.1\.1$'], $config->hosts());

        // config loader filters duplicates
        $this->trustHosts( 'ixp.local' );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$'], $config->hosts());

        // trailing . removed
        $this->trustHosts( "another.ixp.local." );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$','^another\.ixp\.local$'], $config->hosts());

        // app.url is made lowercase
        $this->trustHosts( null );
        $this->appUrl('http://IXP.LOCAL');
        $this->assertEquals(['^ixp\.local$'], $config->hosts());

        // trusthosts config is made lowercase
        $this->trustHosts( 'YOURIXP.LOCAL' );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^yourixp\.local$'], $config->hosts());

        // some mangled input - extra separators
        $this->trustHosts( '10.0.2.2,10.10.1.1,,' );
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^10\.0\.2\.2$', '^10\.10\.1\.1$'], $config->hosts());

        // ipv6 address will be bracketed
        $this->trustHosts('2001:db8::1');
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^\[2001\:db8\:\:1\]$'], $config->hosts());

        // bracketed form also accepted
        $this->trustHosts('[2001:db8::1]');
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^\[2001\:db8\:\:1\]$'], $config->hosts());

        // ipv6 address is compressed
        $this->trustHosts('2001:DB8:0:0:0:0:0:1');
        $this->appUrl('http://ixp.local');
        $this->assertEquals(['^ixp\.local$', '^\[2001\:db8\:\:1\]$'], $config->hosts());

        // unparsable APP_URL but we have a trusted host
        $this->trustHosts('2001:DB8:0:0:0:0:0:1');
        $this->appUrl('_');
        $this->assertEquals(['^\[2001\:db8\:\:1\]$'], $config->hosts());
    }

    public static function dataProviderInvalidHosts(): array
    {
        return [
            'bad ip'            => [
                'appUrlOverride' => null,
                'list' => '1.1..1.1',
                'message' => 'Invalid host in TRUSTED_HOSTS: 1.1..1.1'
            ],
            'contains port'     => [
                'appUrlOverride' => null,
                'list' => 'ixp.local:8080',
                'message' => 'Invalid host in TRUSTED_HOSTS: ixp.local:8080'
            ],
            'contains scheme'   => [
                'appUrlOverride' => null,
                'list' => 'https://ixp.local',
                'message' => 'Invalid host in TRUSTED_HOSTS: https://ixp.local'
            ],
            'contains wildcard' => [
                'appUrlOverride' => null,
                'list' => '*.ixp.local',
                'message' => 'Invalid host in TRUSTED_HOSTS: *.ixp.local'
            ],
            'contains path'     => [
                'appUrlOverride' => null,
                'list' => 'ixp.local/ixp',
                'message' => 'Invalid host in TRUSTED_HOSTS: ixp.local/ixp'
            ],
            'bad appurl' => [
                'appUrlOverride' => 'https://under_score.com',
                'list' => null,
                'message' => 'Invalid host in APP_URL: under_score.com'
            ]
        ];
    }

    #[DataProvider('dataProviderInvalidHosts')]
    public function testInvalidHosts(?string $appUrlOverride, ?string $list, string $message): void
    {
        $config = new TrustHostsConfig();

        // trusthosts config supplements app url with hosts
        if (null !== $appUrlOverride) {
            $this->appUrl($appUrlOverride);
        } else {
            $this->appUrl('http://ixp.local');
        }

        $this->trustHosts( $list );

        $this->expectException(TrustHostsConfigurationException::class);
        $this->expectExceptionMessage($message);

        $config->hosts();
    }

    private function appUrl( mixed $url ): void
    {
        config()->set('app.url', $url);
    }

    private function trustHosts( mixed $hosts ): void
    {
        config()->set('trusthosts.hosts', $hosts);
    }
}
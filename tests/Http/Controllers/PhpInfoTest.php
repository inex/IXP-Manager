<?php

declare(strict_types=1);

namespace Tests\Http\Controllers;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhpInfoTest extends TestCase
{
    public static function dataProviderConfiguredPhpInfo(): array
    {
        return [
            'app in debug mode' => [
                'debugMode'        => true,
                'phpInfoEnabled'   => false,
                'phpinfo'          => true,
            ],

            'phpinfo enabled' => [
                'debugMode'        => false,
                'phpInfoEnabled'   => true,
                'phpinfo'          => true,
            ],

            'disabled' => [
                'debugMode'      => false,
                'phpInfoEnabled' => false,
                'phpinfo'        => false,
            ],
        ];
    }

    #[DataProvider('dataProviderConfiguredPhpInfo')]
    public function testPhpInfoConfiguration( bool $debugMode, bool $phpInfoEnabled, bool $phpinfo ): void
    {
        config()->set( 'app.debug', $debugMode );
        config()->set( 'ixp_fe.frontend.disabled.phpinfo', $phpInfoEnabled === false );

        $this->actingAs( $this->getSuperUser() )
            ->get( route('phpinfo') )
            ->assertOk()
            ->when($phpinfo,
                function ($response) {
                    $response->assertSee( 'PHP Version' );
                },
                function ($response) {
                    $response
                        ->assertDontSee( 'PHP Version' )
                        ->assertSee( 'phpinfo() disabled.' );
                }
            );
    }

    public function testNoPhpInfoForNonSuperAdmin(): void
    {
        config()->set( 'app.debug', true );

        $this->actingAs( $this->getCustAdminUser() )
            ->get( route('phpinfo') )
            ->assertForbidden();

        $this->actingAs( $this->getCustUser() )
            ->get( route('phpinfo') )
            ->assertForbidden();
    }
}
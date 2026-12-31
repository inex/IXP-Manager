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

namespace Tests\Http\Pages;

use Carbon\Carbon;
use Database\Seeders\Tests\PagesDataSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use IXP\Models\DocstoreCustomerDirectory;
use IXP\Models\DocstoreDirectory;
use IXP\Models\User;
use IXP\Services\Validation\Dto\JobState;
use Override;
use Tests\TestCase;

/**
 * Shared set-up for the tests that request every page: PagesTest, EscapedPagesTest and SkinPagesTest.
 *
 * Every optional feature is enabled, records are added so that pages have something to show (PagesDataSeeder), and
 * outbound HTTP requests are not possible.
 */
abstract class PagesTestCase extends TestCase
{
    /**
     * The time the tests run at, as far as Carbon / now() is concerned.
     */
    public const string FROZEN_TIME = '2026-01-15 12:00:00';

    /**
     * The fixed session CSRF token rendered into forms and meta tags.
     */
    public const string CSRF_TOKEN = 'pages-test-csrf-token';

    /**
     * The ID of the validation job the validation results page is requested for.
     */
    public const string VALIDATION_JOB_ID = 'pages-test-job';

    /**
     * The skin (resources/skins/{skin}) to render with, or null for none.
     */
    protected function skin(): ?string
    {
        return null;
    }

    /**
     * Configuration that enables every optional feature, so that its routes and pages exist, with the optional files
     * that an installation makes from the shipped examples. The browser tests use it too.
     *
     * 'ripe-atlas' is hard-coded as disabled (not ready for use) and 'phpinfo' only outputs phpinfo(), so neither is
     * enabled here.
     *
     * @return array<string, mixed>
     */
    public static function configuration(): array
    {
        $features = [
            'app-passwords', 'console-server-connection', 'cust-kit', 'docstore', 'docstore_customer',
            'filtered-prefixes', 'logs', 'logo', 'lg', 'peering-manager', 'peering-matrix', 'rs-filters', 'settings',
        ];

        return array_fill_keys( array_map( fn( string $feature ): string => "ixp_fe.frontend.disabled.{$feature}", $features ), false ) + [
            'ixp_fe.layer2-addresses.customer_can_edit' => true,

            // graphs are cached in files by default, which the tests would share with a development site
            'grapher.cache.store' => 'array',

            'contact_group' => require config_path( 'contact_group.php.dist' ),
            'ixp_tools'     => require config_path( 'ixp_tools.php.dist' ),
            'mailinglists'  => array_merge( require config_path( 'mailinglists.php.dist' ), [ 'enabled' => true ] ),

            // (the trunk's key and its 'name' must match: StatisticsController::trunk() uses the name, Graph\Trunk the key)
            'grapher.backends.mrtg.trunks' => [
                'trunk-1' => [ 'ixpid' => 1, 'name' => 'trunk-1', 'title' => 'PoP 1 to PoP 2 (LAN1)' ],
                'trunk-2' => [ 'ixpid' => 1, 'name' => 'trunk-2', 'title' => 'PoP 1 to PoP 3 (LAN1)' ],
            ],
        ];
    }

    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        $app[ 'config' ]->set( self::configuration() );

        // a skin is searched before the default views, as config/view.php does for VIEW_SKIN
        if( $skin = $this->skin() ) {
            $app[ 'config' ]->set( 'view.paths', [ resource_path( "skins/{$skin}" ), resource_path( 'views' ) ] );
        }
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // the docstore models cache directory hierarchies in static properties, which outlive the
        // application between tests in one PHPUnit process (in production, they last one request)
        DocstoreDirectory::$dirs         = [];
        DocstoreCustomerDirectory::$dirs = [];

        $this->travelTo( Carbon::parse( self::FROZEN_TIME ) );
        Http::preventStrayRequests();

        $this->seed( PagesDataSeeder::class );

        // the CI fixture references docstore files that are not on disk
        Storage::fake( 'docstore' );
        Storage::disk( 'docstore' )->put( 'BaLvISQV7Cn48p8LPaOoPSyJ5hzaKC7rHlqMu5Hd.txt', "Pages test docstore file.\n" );
        Storage::fake( 'docstore_customers' );
        Storage::disk( 'docstore_customers' )->put( '5/7s5yYBsebKN64SHtFkM16pY2OBvkdURPXzW7abmb.pdf', "%PDF-1.4 test\n" );

        $this->withSession( [ '_token' => self::CSRF_TOKEN ] );

        // the validation results page needs a known job
        Cache::store( 'file' )->put( JobState::getCacheKey( self::VALIDATION_JOB_ID ), true, 300 );
    }

    /**
     * Request a URL as a user, and check that it loads.
     *
     * @param string $user guest, custuser, custadmin or superuser
     */
    protected function assertPageLoads( string $user, string $url ): TestResponse
    {
        $response = $user === 'guest' ? $this->get( $url ) : $this->actingAs( $this->user( $user ) )->get( $url );

        $this->assertSame( 200, $response->getStatusCode(),
            "{$url} as {$user}: expected HTTP 200, got {$response->getStatusCode()}"
            . ( $response->exception ? ': ' . $response->exception->getMessage() : '' )
        );

        return $response;
    }

    protected function user( string $user ): User
    {
        return match( $user ) {
            'custuser'  => $this->getCustUser(),
            'custadmin' => $this->getCustAdminUser(),
            'superuser' => $this->getSuperUser(),
        };
    }
}

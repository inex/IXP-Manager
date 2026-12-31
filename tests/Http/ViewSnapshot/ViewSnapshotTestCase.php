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

namespace Tests\Http\ViewSnapshot;

use Carbon\Carbon;
use Database\Seeders\Tests\ViewSnapshotDataSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use IXP\Models\DocstoreCustomerDirectory;
use IXP\Models\DocstoreDirectory;
use IXP\Models\User;
use IXP\Services\Validation\Dto\JobState;
use Override;
use Tests\TestCase;

/**
 * Shared set-up for the view snapshot tests (Tests\Http\ViewSnapshotTest and Tests\Http\SkinViewSnapshotTest).
 *
 * The snapshot tests render pages and generated output, normalise them (SnapshotNormaliser)
 * and compare them with stored snapshots in data/ci/known-good/views/. Their purpose is to
 * prove that refactoring the view layer (e.g. migrating Foil templates to Blade) does not
 * change what users see or what configuration is generated.
 *
 * To (re)generate snapshots, run with IXP_UPDATE_VIEW_SNAPSHOTS=1, e.g.:
 *
 *     IXP_UPDATE_VIEW_SNAPSHOTS=1 ./vendor/bin/phpunit tests/Http/ViewSnapshotTest.php --filter 'superuser /admin/vlan'
 *
 * The snapshots are local: data/ci/known-good/views/ is not in git. Generate them from the code
 * before a change (e.g. from main), then run the tests after it. An intended difference must be
 * explained in the commit message. Without any local snapshots (e.g. in CI) the comparison is
 * skipped, but every page is still requested and must return HTTP 200.
 *
 * Determinism: Carbon time is frozen, extra records are seeded with fixed IDs and timestamps
 * (ViewSnapshotDataSeeder), the CSRF token and Vite asset tags are fixed, and outbound HTTP is
 * blocked. Wall-clock values from native date()/time() calls are masked by SnapshotNormaliser.
 */
abstract class ViewSnapshotTestCase extends TestCase
{
    /**
     * Directory of the stored snapshots, relative to the application's base path.
     */
    public const string SNAPSHOT_DIR = 'data/ci/known-good/views';

    /**
     * The time the tests run at, as far as Carbon / now() is concerned.
     */
    public const string FROZEN_TIME = '2026-01-15 12:00:00';

    /**
     * The fixed session CSRF token rendered into forms and meta tags.
     */
    public const string CSRF_TOKEN = 'view-snapshot-csrf-token';

    /**
     * The ID of the validation job the validation results page is requested for.
     */
    public const string VALIDATION_JOB_ID = 'view-snapshot-job';

    /**
     * The skin (resources/skins/{skin}) to render with, or null for none.
     */
    protected function skin(): ?string
    {
        return null;
    }

    /**
     * Enable every optional frontend feature, so that its routes and views exist and are tested,
     * and load the optional configuration an installation creates from the shipped examples.
     *
     * 'ripe-atlas' is hard-coded as disabled (not ready for use) and 'phpinfo' only outputs
     * phpinfo(), so neither is enabled here.
     */
    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        $features = [
            'app-passwords', 'console-server-connection', 'cust-kit', 'docstore', 'docstore_customer',
            'filtered-prefixes', 'logs', 'logo', 'lg', 'peering-manager', 'peering-matrix', 'rs-filters', 'settings',
        ];

        foreach( $features as $feature ) {
            $app['config']->set( "ixp_fe.frontend.disabled.{$feature}", false );
        }

        $app['config']->set( 'ixp_fe.layer2-addresses.customer_can_edit', true );

        // graphs are cached in files by default, which the tests would share with a development site
        $app['config']->set( 'grapher.cache.store', 'array' );

        // optional configuration files an installation creates from the shipped config/*.php.dist examples
        $app['config']->set( 'contact_group', require config_path( 'contact_group.php.dist' ) );
        $app['config']->set( 'ixp_tools', require config_path( 'ixp_tools.php.dist' ) );
        // (the trunk's key and its 'name' must match: StatisticsController::trunk() uses the name, Graph\Trunk the key)
        $app['config']->set( 'grapher.backends.mrtg.trunks', [
            'trunk-1' => [ 'ixpid' => 1, 'name' => 'trunk-1', 'title' => 'PoP 1 to PoP 2 (LAN1)' ],
            'trunk-2' => [ 'ixpid' => 1, 'name' => 'trunk-2', 'title' => 'PoP 1 to PoP 3 (LAN1)' ],
        ] );
        $app['config']->set( 'mailinglists', array_merge( require config_path( 'mailinglists.php.dist' ), [ 'enabled' => true ] ) );

        // a skin is searched before the default views, as config/view.php does for VIEW_SKIN
        if( $skin = $this->skin() ) {
            $app['config']->set( 'view.paths', [ resource_path( "skins/{$skin}" ), resource_path( 'views' ) ] );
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

        $this->seed( ViewSnapshotDataSeeder::class );

        // the CI fixture references docstore files that are not on disk
        Storage::fake( 'docstore' );
        Storage::disk( 'docstore' )->put( 'BaLvISQV7Cn48p8LPaOoPSyJ5hzaKC7rHlqMu5Hd.txt', "Snapshot docstore file.\n" );
        Storage::fake( 'docstore_customers' );
        Storage::disk( 'docstore_customers' )->put( '5/7s5yYBsebKN64SHtFkM16pY2OBvkdURPXzW7abmb.pdf', "%PDF-1.4 snapshot\n" );

        // render Vite asset tags as their entry points, so snapshots do not depend on built asset hashes
        $this->swap( Vite::class, new class extends Vite {
            #[Override]
            public function __invoke( $entrypoints, $buildDirectory = null ): HtmlString
            {
                return new HtmlString( '<!-- vite: ' . implode( ', ', (array) $entrypoints ) . ' -->' );
            }
        } );

        $this->withSession( [ '_token' => self::CSRF_TOKEN ] );

        // the validation results page needs a known job
        Cache::store( 'file' )->put( JobState::getCacheKey( self::VALIDATION_JOB_ID ), true, 300 );
    }

    /**
     * Request a URL as a user and compare the response with its snapshot.
     *
     * Responses under /api/ and /admin/api/ are generated configuration and other text output, and
     * are compared byte for byte; JSON is pretty-printed; everything else is compared as HTML.
     *
     * @param string $user      guest, custuser, custadmin or superuser
     * @param string $directory the snapshot directory under SNAPSHOT_DIR
     */
    protected function assertUrlMatchesSnapshot( string $user, string $url, string $directory ): void
    {
        $started  = time();
        $response = $user === 'guest' ? $this->get( $url ) : $this->actingAs( $this->user( $user ) )->get( $url );
        $ended    = time();

        $this->assertSame( 200, $response->getStatusCode(),
            "{$url} as {$user}: expected HTTP 200, got {$response->getStatusCode()}"
            . ( $response->exception ? ': ' . $response->exception->getMessage() : '' )
        );

        $mode = match( true ) {
            str_contains( (string) $response->headers->get( 'content-type' ), 'json' )   => SnapshotNormaliser::MODE_JSON,
            str_starts_with( $url, '/api/' ) || str_starts_with( $url, '/admin/api/' ) => SnapshotNormaliser::MODE_EXACT,
            default                                                                      => SnapshotNormaliser::MODE_HTML,
        };

        $this->assertMatchesSnapshot(
            new SnapshotNormaliser( $started, $ended, base_path() )->normalise( $response->getContent(), $mode ),
            $directory . '/' . static::slug( $url ) . ( $mode === SnapshotNormaliser::MODE_HTML ? '.html' : '.txt' ),
        );
    }

    /**
     * Render a view directly (for output that is not served as a page) and compare it with its snapshot.
     *
     * @param array<string, mixed> $data
     */
    protected function assertViewMatchesSnapshot( string $view, array $data, string $mode, string $snapshot ): void
    {
        $started = time();
        $output  = view( $view, $data )->render();

        $this->assertMatchesSnapshot(
            new SnapshotNormaliser( $started, time(), base_path() )->normalise( $output, $mode ),
            $snapshot,
        );
    }

    /**
     * Compare with the stored snapshot, or write it when IXP_UPDATE_VIEW_SNAPSHOTS is set.
     *
     * Skips when there are no local snapshots at all. A single missing snapshot is a failure.
     *
     * @param string $snapshot path relative to SNAPSHOT_DIR
     */
    protected function assertMatchesSnapshot( string $actual, string $snapshot ): void
    {
        $path = base_path( self::SNAPSHOT_DIR . '/' . $snapshot );

        if( getenv( 'IXP_UPDATE_VIEW_SNAPSHOTS' ) ) {
            if( !is_dir( dirname( $path ) ) ) {
                mkdir( dirname( $path ), 0755, true );
            }
            file_put_contents( $path, $actual );
        }

        if( !is_dir( base_path( self::SNAPSHOT_DIR ) ) ) {
            $this->markTestSkipped( 'No local view snapshots: generate them with IXP_UPDATE_VIEW_SNAPSHOTS=1' );
        }

        $this->assertFileExists( $path, "No snapshot {$snapshot}: generate it with IXP_UPDATE_VIEW_SNAPSHOTS=1" );
        $this->assertSame( file_get_contents( $path ), $actual, "Output differs from snapshot {$snapshot}" );
    }

    protected function user( string $user ): User
    {
        return match( $user ) {
            'custuser'  => $this->getCustUser(),
            'custadmin' => $this->getCustAdminUser(),
            'superuser' => $this->getSuperUser(),
        };
    }

    /**
     * A file name for a URL, e.g. /admin/customer/overview/5 -> admin_customer_overview_5
     */
    protected static function slug( string $url ): string
    {
        return trim( preg_replace( '/[^a-z0-9.-]+/i', '_', $url ), '_' );
    }
}

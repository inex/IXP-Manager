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

namespace Tests\Http;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use IXP\Models\PatchPanelPort;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\ViewSnapshot\SnapshotNormaliser;
use Tests\Http\ViewSnapshot\ViewSnapshotTestCase;

/**
 * Snapshot tests of every page and every view-rendered text output that IXP Manager serves,
 * without a skin.
 *
 * Each case requests a URL as one type of user and compares the normalised response with a
 * stored snapshot in data/ci/known-good/views/{user}/. The cases are listed in
 * ViewSnapshot/pages.php, together with every GET route that is deliberately not snapshotted
 * and why. See ViewSnapshotTestCase for how snapshots are made deterministic and regenerated.
 */
class ViewSnapshotTest extends ViewSnapshotTestCase
{
    /**
     * The users pages are requested as: guest (not logged in) and the seeded CI users.
     */
    public const array USERS = [ 'guest', 'custuser', 'custadmin', 'superuser' ];

    /**
     * One case per URL and user, from ViewSnapshot/pages.php.
     *
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        $cases = [];

        foreach( self::manifest()[ 'pages' ] as $urls ) {
            foreach( $urls as [ $url, $users ] ) {
                foreach( $users as $user ) {
                    $cases[ "{$user} {$url}" ] = [ $user, $url ];
                }
            }
        }

        return $cases;
    }

    #[DataProvider( 'pages' )]
    public function testPageMatchesSnapshot( string $user, string $url ): void
    {
        $this->assertUrlMatchesSnapshot( $user, $url, $user );
    }

    /**
     * The Letter of Agency is served as a PDF, so the HTML its view renders is snapshotted directly.
     */
    public function testLetterOfAgencyTemplateMatchesSnapshot(): void
    {
        $this->assertViewMatchesSnapshot( 'patch-panel-port/loa', [ 'ppp' => PatchPanelPort::findOrFail( 2 ) ],
            SnapshotNormaliser::MODE_HTML, 'templates/patch-panel-port_loa_2.html' );
    }

    /**
     * Every GET route must either be snapshotted or excluded with a reason, so new routes are not missed.
     */
    public function testEveryGetRouteIsSnapshotOrExcluded(): void
    {
        $manifest = self::manifest();
        $missing  = [];

        /** @var Route $route */
        foreach( RouteFacade::getRoutes() as $route ) {
            if( !in_array( 'GET', $route->methods(), true ) || $this->isVendorRoute( $route ) ) {
                continue;
            }

            if( !isset( $manifest[ 'pages' ][ $route->uri() ] ) && !isset( $manifest[ 'excluded' ][ $route->uri() ] ) ) {
                $missing[] = $route->uri();
            }
        }

        $this->assertSame( [], $missing,
            "Add these GET routes to tests/Http/ViewSnapshot/pages.php, as pages or as exclusions with a reason"
        );
    }

    /**
     * Every snapshot file must belong to a case, so stale snapshots do not linger after a route changes.
     */
    public function testEverySnapshotFileBelongsToACase(): void
    {
        $expected = [ 'templates/patch-panel-port_loa_2.html' ];

        foreach( self::pages() as [ $user, $url ] ) {
            $expected[] = $user . '/' . self::slug( $url ) . '.html';
            $expected[] = $user . '/' . self::slug( $url ) . '.txt';
        }

        $dir   = base_path( self::SNAPSHOT_DIR );
        $stale = [];

        foreach( [ ...self::USERS, 'templates' ] as $subdir ) {
            foreach( glob( "{$dir}/{$subdir}/*" ) ?: [] as $file ) {
                $relative = substr( $file, strlen( $dir ) + 1 );
                if( !in_array( $relative, $expected, true ) ) {
                    $stale[] = $relative;
                }
            }
        }

        $this->assertSame( [], $stale, 'These snapshot files have no matching case in tests/Http/ViewSnapshot/pages.php' );
    }

    /**
     * Routes registered by packages (Horizon, Telescope, Ignition, ...) are not ours to test.
     */
    private function isVendorRoute( Route $route ): bool
    {
        $action = ltrim( $route->getActionName(), '\\' );

        return !str_starts_with( $action, 'IXP\\' ) && $action !== 'Closure'
            && !str_starts_with( $action, 'Illuminate\\Routing\\' );
    }

    /**
     * @return array{pages: array<string, list<array{string, list<string>}>>, excluded: array<string, string>}
     */
    private static function manifest(): array
    {
        return require __DIR__ . '/ViewSnapshot/pages.php';
    }
}

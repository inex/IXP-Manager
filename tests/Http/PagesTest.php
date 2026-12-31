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
use Tests\Http\Pages\PagesTestCase;

/**
 * Every page, and everything else that is generated from a template, loads for each type of user that can see it.
 *
 * The pages are in Pages/pages.php, with every GET route that is left out and why.
 */
class PagesTest extends PagesTestCase
{
    /**
     * One case per URL and user.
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
    public function testPageLoads( string $user, string $url ): void
    {
        $content = (string)$this->assertPageLoads( $user, $url )->getContent();

        // template code that was not compiled
        $this->assertDoesNotMatchRegularExpression( '/\{!!|!!\}|\{\{|\B@(if|elseif|else|endif|foreach|endforeach|include|section|endsection)\b/', $content );
    }

    /**
     * The Letter of Agency is served as a PDF, so render its template directly.
     */
    public function testLetterOfAgencyRenders(): void
    {
        $this->assertStringContainsString( 'LETTER OF AUTHORITY',
            strtoupper( view( 'patch-panel-port/loa', [ 'ppp' => PatchPanelPort::findOrFail( 2 ) ] )->render() ) );
    }

    /**
     * Every GET route must be in Pages/pages.php, as a page or left out with a reason, so that new ones are not missed.
     */
    public function testEveryGetRouteIsListed(): void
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
            'Add these GET routes to tests/Http/Pages/pages.php, as pages or as exclusions with a reason' );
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
        return require __DIR__ . '/Pages/pages.php';
    }
}

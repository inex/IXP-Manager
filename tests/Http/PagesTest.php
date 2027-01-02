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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route as RouteFacade;
use IXP\Models\Customer;
use IXP\Models\PatchPanelPort;
use IXP\Services\Diagnostics\DiagnosticResult;
use IXP\Services\Diagnostics\DiagnosticResultSet;
use IXP\Services\Diagnostics\Suites\CustomerDiagnosticSuite;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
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

        // what the content security policy would block
        $this->assertDoesNotMatchRegularExpression( '#<script(?![^>]*( src=| nonce=| type="application/json"))[^>]*>#', $content, 'Put scripts in resources/js/pages' );
        $this->assertDoesNotMatchRegularExpression( '#<[a-z][^<>]* on[a-z]+=["\']#', $content, 'Use the attributes and scripts in resources/js, and not onclick="..."' );

        // links to the documentation are to the version that is installed (generated configuration only mentions it in comments)
        if( !preg_match( '#^/(admin/)?(api|grapher)/#', $url ) ) {
            preg_match_all( '#href=["\']?(https?://docs\.ixpmanager\.org[^"\'\s>]*)#', $content, $links );
            foreach( $links[ 1 ] as $link ) {
                $this->assertStringStartsWith( documentation_url( '' ), $link, 'Use documentation_url()' );
            }
        }
    }

    /**
     * ... also where the tests above do not get to, such as messages and lists that are empty.
     */
    public function testDocumentationLinksHaveNoFixedVersion(): void
    {
        $wrong = [];
        foreach( Finder::create()->files()->name( '*.php' )->in( [ app_path(), config_path(), resource_path( 'views' ), resource_path( 'skins' ) ] )->notPath( [ 'api/v4', 'services/grapher' ] ) as $file ) {
            foreach( explode( "\n", $file->getContents() ) as $number => $line ) {
                // (not in comments)
                if( preg_match( '#docs\.ixpmanager\.org/(latest|dev|\d)#', $line ) && !preg_match( '#^\s*(\*|//|\#|/\*|;;|\||\{\{--)#', $line ) ) {
                    $wrong[] = $file->getPathname() . ':' . ( $number + 1 );
                }
            }
        }

        $this->assertSame( [], $wrong, 'Use documentation_url() for these links' );
    }

    /**
     * Each page that the side menu links to is highlighted in it, with its submenu open.
     */
    public function testSideMenuShowsTheCurrentPage(): void
    {
        $wrong = [];
        $seen  = [];
        $urls  = [ route( 'customer@list' ) ];

        // submenus are only there on their own pages, so look for more links on each page
        while( $url = array_shift( $urls ) ) {
            $seen[] = $url;

            $page = \Dom\HTMLDocument::createFromString( (string)$this->assertPageLoads( 'superuser', $url )->getContent(), LIBXML_NOERROR );

            $active = [];
            foreach( $page->querySelectorAll( '#side-navbar li.active > a' ) as $link ) {
                $active[] = $link->getAttribute( 'href' );
            }

            if( !in_array( $url, $active, true ) ) {
                $wrong[] = $url;
            }

            // Telescope has a target, and is not ours. PHP Info is not a page of ours either.
            foreach( $page->querySelectorAll( '#side-navbar li > a:not([target])' ) as $link ) {
                $href = $link->getAttribute( 'href' );

                if( $href !== route( 'utils/phpinfo' ) && !in_array( $href, [ ...$seen, ...$urls ], true ) ) {
                    $urls[] = $href;
                }
            }
        }

        $this->assertContains( route( 'logo@logos' ), $seen );
        $this->assertSame( [], $wrong, 'These pages are not highlighted in the side menu: see layouts/menu' );
    }

    /**
     * Development sites only have the "dummy" backend for graphs, with samples, which has to do for every page.
     */
    public function testStatisticsWithSampleGraphs(): void
    {
        config()->set( 'grapher.backend', [ 'dummy' ] );

        $urls = [];
        foreach( self::pages() as [ $user, $url ] ) {
            if( $user === 'superuser' && preg_match( '#^/(admin/)?statistics/#', $url ) ) {
                $urls[] = $url;
                $this->assertPageLoads( $user, $url );
            }
        }
        $this->assertGreaterThan( 10, count( $urls ) );
    }

    /**
     * The diagnostics of a customer, which are of switches that the tests do not have.
     */
    public function testDiagnosticsRender(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $customer = Customer::findOrFail( 5 );

        $set = new DiagnosticResultSet( new CustomerDiagnosticSuite( $customer ) );
        $set->add( [
            new DiagnosticResult( name: 'First <x-raw>', result: DiagnosticResult::TYPE_WARN, narrative: 'Text <x-raw>', infoBadge: '<span class="badge">Live</span>' ),
            new DiagnosticResult( name: 'Second', result: DiagnosticResult::TYPE_GOOD, narrativeHtml: '<pre>Output</pre>' ),
        ] );
        $set->addSubset( new DiagnosticResultSet( new CustomerDiagnosticSuite( $customer ), new DiagnosticResult( name: 'Of the subset', result: DiagnosticResult::TYPE_FATAL ) ) );

        $page = $this->view( 'diagnostics/newresults', [ 'customer' => $customer, 'resultSets' => [ $set ], 'enabledTypes' => [ DiagnosticResult::TYPE_WARN ] ] );

        $page->assertSeeInOrder( [ 'First <x-raw>', 'Text <x-raw>', 'Second', 'Of the subset' ] )
            ->assertSeeHtml( [ '<span class="badge">Live</span>', '<pre>Output</pre>' ] )
            ->assertDontSee( [ '<x-raw>', '&lt;span', '&lt;pre' ], false );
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
     * There is no jQuery, nor what was used with it. Skins may still have scripts that bring their own.
     */
    public function testNothingNeedsJquery(): void
    {
        $found = [];
        foreach( [ ...File::allFiles( resource_path( 'views' ) ), ...File::allFiles( resource_path( 'js' ) ) ] as $file ) {
            if( preg_match( '/(?<![\w$])\$\(|(?<![\w$])\$\.[a-z]|jQuery|bootbox|select2/', $file->getContents(), $match ) ) {
                $found[ $file->getRelativePathname() ] = $match[ 0 ];
            }
        }

        $this->assertSame( [], $found );
    }

    /**
     * The scripts that templates load exist. (Other tests do not notice, as they run without the frontend build.)
     */
    public function testPageScriptsExist(): void
    {
        $used = [];
        foreach( File::allFiles( resource_path( 'views' ) ) as $file ) {
            preg_match_all( "/'script'\s*=>\s*'([^']+)'/", $file->getContents(), $matches );
            array_push( $used, ...$matches[ 1 ] );
        }

        $this->assertNotEmpty( $used );
        foreach( $used as $script ) {
            $this->assertFileExists( resource_path( "js/pages/{$script}.js" ) );
        }

        $scripts = array_map( fn( $file ): string => substr( $file->getRelativePathname(), 0, -3 ), File::allFiles( resource_path( 'js/pages' ) ) );
        $this->assertSame( [], array_values( array_diff( $scripts, $used ) ), 'These scripts are not used' );
    }

    /**
     * Routes registered by packages (Telescope, Ignition, ...) are not ours to test.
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

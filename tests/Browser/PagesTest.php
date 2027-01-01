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

namespace Tests\Browser;

use Database\Seeders\Tests\PagesDataSeeder;
use Facebook\WebDriver\WebDriverDimension;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;
use Tests\Http\Pages\PagesTestCase;
use Tests\Http\PagesTest as HttpPagesTest;

/**
 * Open every page (see tests/Http/Pages/pages.php) in a browser, as each type of user that can see it.
 *
 * This does not use the pages: the other browser tests do so. It finds what is wrong as soon as a page is opened: errors in
 * its JavaScript, files that are missing, menus, tabs and dialogs that point at nothing, tables that stay hidden, and
 * pages that do not fit on a small screen.
 *
 * To save a picture of every page, for comparing before and after a change to how pages look, set DUSK_PICTURES to a
 * directory:
 *
 *     DUSK_PICTURES=/tmp/before ./vendor/bin/phpunit tests/Browser/PagesTest.php
 */
class PagesTest extends DuskTestCase
{
    /** Widths that pictures are taken at: a desktop, and the narrowest that Chrome can be. */
    private const array PICTURE_WIDTHS = [ 1600, 500 ];

    /** Widths that every page has to fit: a phone (the narrowest that Chrome can be), a tablet and a small laptop. */
    private const array WIDTHS = [ 500, 768, 1024 ];

    /** What is wider than the screen, other than in something that scrolls by itself. */
    private const string TOO_WIDE = <<<'JS'
        const width = document.documentElement.clientWidth;
        if( document.documentElement.scrollWidth <= width + 1 ) return null;

        const scrolls = e => e && ( [ 'auto', 'scroll', 'hidden' ].includes( getComputedStyle( e ).overflowX ) || scrolls( e.parentElement ) );
        const wide = [ ...document.querySelectorAll( 'body *' ) ].find( e => e.getBoundingClientRect().right > width + 1 && !scrolls( e.parentElement ) );

        return wide ? wide.outerHTML.slice( 0, 160 ).replace( /\s+/g, ' ' ) : 'unknown element';
        JS;

    /** Finds problems in the page, as a list of strings. */
    private const string PROBLEMS = <<<'JS'
        const problems = [];
        const visible  = e => e.getClientRects().length > 0;
        const describe = e => e.outerHTML.slice( 0, 160 ).replace( /\s+/g, ' ' );

        document.querySelectorAll( '[data-toggle], [data-bs-toggle]' ).forEach( e => {
            const type = e.dataset.bsToggle ?? e.dataset.toggle;
            if( [ 'tab', 'pill', 'collapse', 'modal' ].includes( type ) ) {
                const target = e.dataset.bsTarget ?? e.dataset.target ?? e.getAttribute( 'href' );
                let found = null;
                try { found = document.querySelector( target ); } catch( error ) { /* not a selector */ }
                if( !found ) problems.push( `${type} without its target: ${describe( e )}` );
            }
            if( type === 'dropdown' && !e.parentElement.querySelector( '.dropdown-menu' ) ) {
                problems.push( `dropdown without a menu: ${describe( e )}` );
            }
        } );

        document.querySelectorAll( 'img' ).forEach( e => {
            // (there is no traffic data for graphs in the test setup)
            if( e.src.includes( '/grapher/' ) || e.src === 'data:image/png;base64,' ) return;
            if( visible( e ) && e.complete && e.naturalWidth === 0 ) problems.push( `image does not load: ${describe( e )}` );
        } );

        // lists are hidden until DataTables has set them up
        document.querySelectorAll( 'table.collapse' ).forEach( e => {
            if( getComputedStyle( e ).display === 'none' ) problems.push( `table is still hidden: ${describe( e )}` );
        } );

        return problems;
        JS;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed( PagesDataSeeder::class );

        // the web server uses the same directories: see TestingStorageServiceProvider
        Storage::fake( 'docstore' )->put( 'BaLvISQV7Cn48p8LPaOoPSyJ5hzaKC7rHlqMu5Hd.txt', "Pages test docstore file.\n" );
        Storage::fake( 'docstore_customers' );

        $this->overrideServerConfig( PagesTestCase::configuration() );
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function users(): array
    {
        return [
            'guest'     => [ 'guest', null ],
            'custuser'  => [ 'custuser', 'imcustuser' ],
            'custadmin' => [ 'custadmin', 'imcustadmin' ],
            'superuser' => [ 'superuser', 'travis' ],
        ];
    }

    #[DataProvider( 'users' )]
    public function testEveryPageOpensWithoutProblems( string $user, ?string $username ): void
    {
        $open = function( Browser $browser ) use ( $user ): void {
            $problems = [];

            foreach( $this->urls( $user ) as $url ) {
                $browser->visit( $url )->pause( 50 );

                $found = $browser->script( self::PROBLEMS )[ 0 ];
                foreach( $browser->driver->manage()->getLog( 'browser' ) as $entry ) {
                    // (a browser asks for this by itself on a page that names no icon)
                    if( $entry[ 'level' ] === 'SEVERE' && !str_contains( $entry[ 'message' ], '/favicon.ico' ) && !str_contains( $entry[ 'message' ], '/grapher/' ) ) {
                        $found[] = $entry[ 'message' ];
                    }
                }

                foreach( self::WIDTHS as $width ) {
                    $browser->resize( $width, 1200 );
                    if( $browser->script( self::TOO_WIDE )[ 0 ] && $wide = $browser->pause( 200 )->script( self::TOO_WIDE )[ 0 ] ) { // (still, after a moment)
                        $found[] = "wider than a screen of {$width} pixels: {$wide}";
                    }
                }
                $browser->resize( 1600, 1200 );

                if( $found ) {
                    $problems[ $url ] = $found;
                }

                $this->takePictures( $browser, $user, $url );
            }

            $this->assertSame( [], $problems );
        };

        $username === null ? $this->browse( $open ) : $this->browseAs( $username, $open );
    }

    /**
     * The tabs work whatever the name of the infrastructure.
     */
    public function testLookingGlassTabs(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/lg' )
                ->assertVisible( '#looking-glasses > .tab-pane.active' )
                ->assertSeeIn( '#looking-glasses > .tab-pane.active', 'LAN1' )
                ->clickLink( 'Infrastructure #2' )
                ->waitForTextIn( '#looking-glasses > .tab-pane.active', 'LAN2' )
                ->assertDontSeeIn( '#looking-glasses > .tab-pane.active', 'LAN1' );
        } );
    }

    /**
     * On a small screen, the menus are opened by buttons in the header.
     */
    public function testMenusOnASmallScreen(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->resize( 500, 1000 )
                ->visit( '/admin/dashboard' )
                ->assertMissing( '#side-navbar' )
                ->assertMissing( '#navbarSupportedContent' )
                ->click( '#sidebarCollapse' )
                ->waitFor( '#side-navbar' )
                ->pause( 400 )
                ->click( '#side-navbar .btn-close' )
                ->waitUntilMissing( '#side-navbar' )
                ->click( '#sidebarCollapse' )
                ->waitFor( '#side-navbar' )
                ->pause( 400 )
                ->with( '#side-navbar', fn( Browser $menu ) => $menu->clickLink( 'Facilities' ) )
                ->waitForLocation( '/admin/facility/list' )
                ->click( '.ixp-header .navbar-toggler' )
                ->waitFor( '#navbarSupportedContent.show' )
                ->clickLink( 'My Account' )
                ->waitFor( '#my-account-dd' )
                ->assertSeeIn( '#my-account-dd', 'Logout' )
                ->resize( 1600, 1200 )
                ->assertVisible( '#side-navbar' );
        } );
    }

    /**
     * Lists hide the columns that do not fit, and show them again if there is room, e.g. when a tablet is turned.
     */
    public function testListsFollowTheWidthOfTheScreen(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/patch-panel-port/list' )
                ->waitForText( 'Colocation Ref' )
                ->resize( 500, 1000 )
                ->waitUntilMissingText( 'Colocation Ref' )
                ->resize( 1600, 1200 )
                ->waitForText( 'Colocation Ref' );
        } );
    }

    /**
     * The buttons show and hide results by their type, and the details of a result open when it is clicked.
     */
    public function testDiagnosticsResults(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/diagnostics/irrdb/5' );

            $types   = fn( string $filter ): array => $browser->script( "return [ ...new Set( [ ...document.querySelectorAll( '.result-line' ) ].filter( e => {$filter} ).map( e => e.dataset.status ) ) ];" )[ 0 ];
            $visible = 'e.getClientRects().length > 0';
            $all     = $types( 'true' );
            $this->assertNotEmpty( $all );

            foreach( $all as $type ) {
                $button = ".result-toggle[data-status='{$type}']";
                $before = in_array( $type, $types( $visible ), true );
                $browser->click( $button );
                $this->assertSame( !$before, in_array( $type, $types( $visible ), true ) );
                if( $before ) {
                    $browser->click( $button );
                }
            }

            $this->assertEqualsCanonicalizing( $all, $types( $visible ) );
            $browser->assertMissing( '.result-more' )
                ->click( 'details.result-line summary' )
                ->waitFor( '.result-more' );
        } );
    }

    /**
     * The pages that this user can see. Generated configuration and JSON are not pages.
     *
     * @return list<string>
     */
    private function urls( string $user ): array
    {
        $urls = [];

        foreach( HttpPagesTest::pages() as [ $as, $url ] ) {
            // (the results of a validation need a job that has run: see ValidationControllerTest)
            if( $as === $user && !preg_match( '#^/(admin/)?api/|^/admin/validation/view/#', $url ) ) {
                $urls[] = $url;
            }
        }

        $this->assertNotEmpty( $urls );

        return $urls;
    }

    private function takePictures( Browser $browser, string $user, string $url ): void
    {
        if( !( $directory = getenv( 'DUSK_PICTURES' ) ) ) {
            return;
        }

        foreach( self::PICTURE_WIDTHS as $width ) {
            File::ensureDirectoryExists( "{$directory}/{$width}/{$user}" );

            $browser->driver->manage()->window()->setSize( new WebDriverDimension( $width, 1200 ) );
            $height = (int)$browser->script( 'return document.documentElement.scrollHeight;' )[ 0 ];
            $browser->driver->manage()->window()->setSize( new WebDriverDimension( $width, min( max( $height + 150, 1200 ), 6000 ) ) );
            $browser->pause( 350 ); // lists follow the width after a moment
            $browser->driver->takeScreenshot( "{$directory}/{$width}/{$user}/" . trim( preg_replace( '/[^a-z0-9.-]+/i', '_', $url ), '_' ) . '.png' );
        }

        $browser->resize( 1600, 1200 );
    }
}

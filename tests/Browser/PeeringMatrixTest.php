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

use Laravel\Dusk\Browser;
use Override;
use Tests\DuskTestCase;
use Tests\Trait\ModifiesEnv;

/**
 * The peering matrix: what is highlighted, zooming, and the types of peering.
 *
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class PeeringMatrixTest extends DuskTestCase
{
    use ModifiesEnv;

    #[Override]
    protected function setUp(): void
    {
        $this->overrideEnv( [ 'IXP_FE_FRONTEND_DISABLED_PEERING_MATRIX' => 'false' ] );
        parent::setUp();
    }

    public function testHighlight(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/peering-matrix' )->waitFor( '#table-pm' );
            [ $x, $y, $other ] = $this->asns( $browser );

            // pointing at a peering highlights both networks
            $browser->mouseover( "#td-{$x}-{$y}" );
            $this->assertClass( $browser, "#td-name-{$x}", 'highlight2' );
            $this->assertClass( $browser, "#td-name-{$y}", 'highlight' );
            $this->assertClass( $browser, "#th-as-{$y}", 'highlight' );
            $browser->mouseover( '#btn-zoom-in' );
            $this->assertClass( $browser, "#td-name-{$x}", 'highlight2', false );
            $this->assertClass( $browser, "#td-name-{$y}", 'highlight', false );

            // clicking on it keeps them, until the next click
            $browser->click( "#td-{$x}-{$y}" )->mouseover( "#td-{$x}-{$other}" );
            $this->assertClass( $browser, "#td-name-{$y}", 'highlight' );
            $this->assertClass( $browser, "#td-name-{$other}", 'highlight', false );
            $browser->click( "#td-{$x}-{$other}" )->mouseover( '#btn-zoom-in' );
            $this->assertClass( $browser, "#td-name-{$y}", 'highlight', false );

            // pointing at the top of a column highlights its network
            $browser->mouseover( "#th-as-{$y}" );
            $this->assertClass( $browser, "#td-asn-{$y}", 'highlight' );
            $browser->mouseover( '#btn-zoom-in' );
            $this->assertClass( $browser, "#td-asn-{$y}", 'highlight', false );
        } );
    }

    /**
     * Clicking on an AS number at the top shows its column only.
     */
    public function testOneColumn(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/peering-matrix' )->waitFor( '#table-pm' );
            [ $x, $y, $other ] = $this->asns( $browser );

            $browser->click( "#th-as-{$y}" )
                ->assertVisible( "#td-{$x}-{$y}" )
                ->assertMissing( "#td-{$x}-{$other}" )
                ->assertMissing( "#th-as-{$other}" )
                ->click( "#th-as-{$y}" )
                ->assertVisible( "#td-{$x}-{$other}" )
                ->assertVisible( "#th-as-{$other}" );
        } );
    }

    public function testZoom(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/peering-matrix' )->waitFor( '#table-pm' );
            $size = fn(): float => (float)$browser->script( "return parseFloat( getComputedStyle( document.querySelector( '#tbody-pm td.name' ) ).fontSize );" )[ 0 ];

            $sizes = [ $size() ];
            for( $i = 0; $i < 3; $i++ ) {
                $browser->click( '#btn-zoom-in' );
                $this->assertGreaterThan( end( $sizes ), $sizes[] = $size() );
            }
            $browser->click( '#btn-zoom-in' ); // as large as it goes
            $this->assertSame( end( $sizes ), $size() );

            for( $i = 0; $i < 4; $i++ ) {
                $before = $size();
                $browser->click( '#btn-zoom-out' );
                $this->assertLessThan( $before, $size() );
            }
            $before = $size();
            $browser->click( '#btn-zoom-out' );
            $this->assertSame( $before, $size() );
        } );
    }

    public function testTypesOfPeering(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/peering-matrix' )->waitFor( '#table-pm' );
            $peered = fn( string $type ): array => $browser->script( "return [ ...new Set( [ ...document.querySelectorAll( 'td.{$type}' ) ].map( td => td.classList.contains( 'peered' ) + '/' + td.classList.contains( 'not-peered' ) ) ) ];" )[ 0 ];
            $this->assertSame( [ 'true/false' ], $peered( 'rs-only' ) );

            foreach( [ 'bi' => [ 'Bilateral Peerings', 'false/true' ], 'rs' => [ 'Route Server Peerings', 'true/false' ], 'all' => [ 'All Peerings', 'true/false' ] ] as $filter => [ $label, $routeServer ] ) {
                $browser->click( '#peer-btn-group .dropdown-toggle' )
                    ->waitFor( "#peer-filter-{$filter}" )
                    ->click( "#peer-filter-{$filter}" )
                    ->assertSeeIn( '#peer-dd-text', $label );
                $this->assertSame( [ $routeServer ], $peered( 'rs-only' ) );
                $this->assertClass( $browser, "#peer-filter-{$filter}", 'active' );
            }
        } );
    }

    /**
     * @return list<string> three AS numbers in the matrix
     */
    private function asns( Browser $browser ): array
    {
        $asns = $browser->script( "return [ ...document.querySelectorAll( '.th-as' ) ].map( th => th.dataset.id );" )[ 0 ];
        $this->assertGreaterThanOrEqual( 3, count( $asns ) );

        return array_slice( $asns, 0, 3 );
    }

    private function assertClass( Browser $browser, string $selector, string $class, bool $has = true ): void
    {
        $this->assertSame( $has, $browser->script( "return document.querySelector( '{$selector}' ).classList.contains( '{$class}' );" )[ 0 ], "{$selector} .{$class}" );
    }
}

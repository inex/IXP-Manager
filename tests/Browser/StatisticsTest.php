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
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;
use Tests\Http\Pages\PagesTestCase;

/**
 * The options above graphs, and how traffic is shown in tables.
 *
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class StatisticsTest extends DuskTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed( PagesDataSeeder::class );
        $this->overrideServerConfig( PagesTestCase::configuration() );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        $pages = [ 'ixp', 'infrastructure/1', 'vlan/1/4', 'switch/1', 'location/1', 'trunk/trunk-1', 'core-bundle/1', 'p2p-totals/5/2', 'p2p-per-vlan/5/2' ];

        return array_combine( $pages, array_map( fn( string $page ): array => [ $page ], $pages ) );
    }

    /**
     * Choosing any option shows its graphs, and keeps the others as they were.
     */
    #[DataProvider( 'pages' )]
    public function testChoosingAnOptionShowsItsGraphs( string $page ): void
    {
        $this->browseAs( 'travis', function( Browser $browser ) use ( $page ): void {
            $chosen = fn(): array => $browser->script( "return Object.fromEntries( [ ...document.querySelectorAll( '#filter-row select' ) ].map( s => [ s.id, s.value ] ) );" )[ 0 ];

            $browser->visit( "/statistics/{$page}" );
            $this->assertNotEmpty( $options = $chosen() );

            foreach( array_keys( $options ) as $id ) {
                $other = $browser->script( "return [ ...document.querySelectorAll( '#{$id} option' ) ].map( o => o.value ).find( v => v !== document.querySelector( '#{$id}' ).value ) ?? null;" )[ 0 ];
                if( $other === null ) {
                    continue; // there is only one to choose
                }

                $browser->script( 'window.beforeChange = true;' );
                $browser->select( "#{$id}", $other )
                    ->waitUntil( 'window.beforeChange === undefined && document.readyState === "complete"' );

                $options[ $id ] = $other;
                $this->assertSame( $options, $chosen(), $id );
            }
        }, [ '/grapher/' ] );
    }

    /**
     * An interface can only be chosen with a protocol that it has, and the other way around.
     */
    public function testInterfaceAndProtocolMatch(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $options = fn( string $id ): array => $browser->script( "return [ ...document.querySelectorAll( '#{$id} option' ) ].map( o => o.value );" )[ 0 ];

            DB::table( 'vlaninterface' )->update( [ 'ipv4enabled' => 1, 'ipv6enabled' => 1 ] );
            $browser->visit( '/statistics/p2ps/5' );
            $this->assertGreaterThan( 1, count( $options( 'select_network' ) ) );
            [ $both, $ipv6Only ] = $options( 'select_network' );
            DB::table( 'vlaninterface' )->where( 'id', $ipv6Only )->update( [ 'ipv4enabled' => 0 ] );

            $browser->visit( '/statistics/p2ps/5?protocol=ipv6' )
                ->select( '#select_network', $ipv6Only );
            $this->assertSame( [ 'ipv6' ], $options( 'select_protocol' ) );

            $browser->select( '#select_network', $both );
            $this->assertSame( [ 'ipv4', 'ipv6' ], $options( 'select_protocol' ) );

            $browser->select( '#select_protocol', 'ipv4' );
            $this->assertNotContains( $ipv6Only, $options( 'select_network' ) );
            $browser->assertSelected( '#select_network', $both )
                ->select( '#select_protocol', 'ipv6' );
            $this->assertContains( $ipv6Only, $options( 'select_network' ) );
            $browser->assertSelected( '#select_network', $both );
        }, [ '/grapher/' ] );
    }

    /**
     * Traffic is shown with a suitable unit, and sorted by its amount.
     */
    public function testLeagueTable(): void
    {
        $periods = fn( int $in ): array => collect( [ 'day', 'week', 'month', 'year' ] )->flatMap( fn( string $p ): array => [
            "{$p}_avg_in" => $in, "{$p}_avg_out" => $in, "{$p}_max_in" => $in * 2, "{$p}_max_out" => $in * 2, "{$p}_tot_in" => $in * 100, "{$p}_tot_out" => $in * 100,
        ] )->all();
        DB::table( 'traffic_daily' )->insert( [
            [ 'day' => today()->subDay()->format( 'Y-m-d' ), 'cust_id' => 2, 'category' => 'bits', ...$periods( 900_000 ) ],
            [ 'day' => today()->subDay()->format( 'Y-m-d' ), 'cust_id' => 5, 'category' => 'bits', ...$periods( 2_000_000_000 ) ],
        ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            foreach( [ 'max' => [ '4 Gbps', '2 Mbps' ], 'average' => [ '2 Gbps', '900 Kbps' ], 'data' => [ 'GB', 'MB' ] ] as $metric => [ $first, $second ] ) {
                $browser->visit( '/admin/statistics/league-table' )
                    ->select( 'metric', $metric )
                    ->select( 'category', 'bits' )
                    ->type( 'day', today()->subDay()->format( 'Y-m-d' ) )
                    ->press( 'Submit' )
                    ->waitForText( 'Imagine' );

                $rows = $browser->script( "return [ ...document.querySelectorAll( '#ixpDataTable tbody tr' ) ].map( tr => tr.innerText.replaceAll( '\u00a0', ' ' ) );" )[ 0 ];
                $this->assertCount( 2, $rows );
                $this->assertStringContainsString( 'Imagine', $rows[ 0 ] );
                $this->assertStringContainsString( $first, $rows[ 0 ] );
                $this->assertStringContainsString( $second, $rows[ 1 ] );
            }
        } );
    }

    public function testUtilisation(): void
    {
        $day     = today()->subDay()->format( 'Y-m-d' );
        $periods = fn( int $in ): array => collect( [ 'day', 'week', 'month', 'year' ] )->flatMap( fn( string $p ): array => [
            "{$p}_avg_in" => $in, "{$p}_avg_out" => $in, "{$p}_max_in" => $in * 2, "{$p}_max_out" => $in, "{$p}_max_in_at" => "{$day} 10:00:00", "{$p}_max_out_at" => "{$day} 10:00:00", "{$p}_tot_in" => $in, "{$p}_tot_out" => $in,
        ] )->all();
        DB::table( 'traffic_daily_phys_ints' )->insert( [ 'day' => $day, 'physicalinterface_id' => 7, 'category' => 'bits', ...$periods( 450_000_000 ) ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/statistics/utilisation' )
                ->waitForText( 'Imagine' );
            $row = $browser->script( "return document.querySelector( '#ixpDataTable tbody tr' ).innerText.replaceAll( '\u00a0', ' ' );" )[ 0 ];
            $this->assertStringContainsString( '900.0 Mbps', $row );
            $this->assertStringContainsString( '450.0 Mbps', $row );
        } );
    }
}

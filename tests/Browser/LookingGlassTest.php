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

use IXP\Models\Router;
use Laravel\Dusk\Browser;
use Override;
use Tests\DuskTestCase;
use Tests\Trait\FakesRouterApi;
use Tests\Trait\ModifiesEnv;

/**
 * The looking glass, with a stand-in for the API of a router.
 *
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class LookingGlassTest extends DuskTestCase
{
    use FakesRouterApi;
    use ModifiesEnv;

    private const string ROUTER = 'rs1-lan1-ipv4';

    private const string DETAILS = '#route-modal';

    #[Override]
    protected function setUp(): void
    {
        $this->overrideEnv( [ 'IXP_FE_FRONTEND_DISABLED_LOOKING_GLASS' => 'false' ] );
        parent::setUp();

        $route = fn( string $network, bool $primary, array $asPath ): array => [
            'network' => $network, 'gateway' => '192.0.2.36', 'from_protocol' => 'pb_0001_as64496', 'age' => '2026-01-02T03:04:05+00:00',
            'primary' => $primary, 'metric' => 100, 'type' => [ 'BGP', 'univ' ],
            'bgp'     => [ 'origin' => 'IGP', 'as_path' => $asPath, 'next_hop' => '192.0.2.36', 'local_pref' => '100', 'large_communities' => [ [ 64511, 1000, 1 ] ] ],
        ];
        $routes = [ $route( '198.51.100.0/24', true, [ 64496 ] ), $route( '203.0.113.0/24', false, [ 64496, 64497 ] ), $route( '9.0.0.0/8', true, [ 64498 ] ) ];
        $api    = [ 'version' => '1.2.3', 'max_routes' => 1000 ];
        $change = [ 'received' => 5, 'rejected' => 1, 'filtered' => 2, 'ignored' => 0, 'accepted' => 2 ];
        $session = [
            'bird_protocol' => 'BGP', 'table' => 't_0001_as64496', 'state' => 'up', 'state_changed' => '2026-01-01', 'connection' => 'Established', 'description' => 'AS64496 - Example',
            'preference' => 100, 'input_filter' => 'f_import_as64496', 'output_filter' => 'f_export_as64496', 'import_limit' => 1000, 'limit_action' => 'restart', 'route_limit_at' => 850,
            'routes' => [ 'imported' => 3, 'exported' => 7, 'preferred' => 2 ], 'bgp_state' => 'Established', 'neighbor_address' => '192.0.2.36', 'neighbor_as' => 64496, 'neighbor_id' => '192.0.2.36',
            'neighbor_capabilities' => [ 'refresh', 'AS4' ], 'bgp_session' => [ 'external', 'route-server' ], 'source_address' => '192.0.2.8', 'hold_timer' => '180/180', 'keepalive' => '60/60',
            'route_changes' => [ 'import_updates' => $change, 'import_withdraws' => $change, 'export_updates' => $change, 'export_withdraws' => $change ],
        ];
        $down = [ 'state' => 'start', 'bgp_state' => 'Active', 'neighbor_address' => '192.0.2.9', 'neighbor_as' => 64497, 'description' => 'AS64497 - Down', 'import_limit' => 0, 'routes' => null, 'route_changes' => null, 'neighbor_capabilities' => [], 'bgp_session' => [], 'table' => 't_0002_as64497' ];

        $url = $this->startRouterApi( [
            'status'                                       => [ 'api' => $api, 'status' => [ 'version' => '2.17.1', 'router_id' => '192.0.2.8', 'server_time' => '2026-01-02T03:04:05+00:00', 'last_reconfig' => '2026-01-02T03:04:05+00:00', 'last_reboot' => '2025-12-01T10:00:00+00:00' ] ],
            'symbols'                                      => [ 'api' => $api, 'symbols' => [ 'routing table' => [ 'master4', 't_0001_as64496' ], 'protocol' => [ 'pb_0001_as64496', 'pb_0002_as64497' ] ] ],
            'protocols/bgp'                                => [ 'api' => $api, 'protocols' => [ 'pb_0001_as64496' => $session, 'pb_0002_as64497' => [ ...$session, ...$down ] ] ],
            'routes/table/t_0001_as64496'                  => [ 'api' => $api, 'routes' => $routes ],
            'routes/protocol/pb_0001_as64496'              => [ 'api' => $api, 'routes' => $routes ],
            'route/203.0.113.0/24/table/t_0001_as64496'    => [ 'api' => $api, 'routes' => [ $routes[ 1 ] ] ],
            'route/203.0.113.0/24/table/master4'           => [ 'api' => $api, 'routes' => [ $routes[ 1 ] ] ],
            'route/203.0.113.0/24/protocol/pb_0001_as64496' => [ 'api' => $api, 'routes' => [ $routes[ 1 ] ] ],
        ] );
        Router::whereHandle( self::ROUTER )->update( [ 'api_type' => Router::API_TYPE_BIRDSEYE, 'api' => $url, 'software' => Router::SOFTWARE_BIRD2 ] );
    }

    /**
     * The list of routers opens one, by clicking anywhere on its row.
     */
    public function testChooseARouter(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/lg' )
                ->click( ".table-router tr[data-href$='/" . self::ROUTER . "'] td" )
                ->waitForLocation( '/lg/' . self::ROUTER )
                ->assertPresent( '#bgpsummary' );
        } );
    }

    public function testBgpSummary(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/lg/' . self::ROUTER )
                ->assertSeeIn( '#bgpsummary', 'AS64496 - Example' )
                ->assertSeeIn( '#bgpsummary', '850/1000' );

            // IP addresses are sorted by their value, and not as text
            $browser->click( '#bgpsummary thead th:nth-child(1)' );
            $this->assertColumn( $browser, '#bgpsummary', 1, [ '192.0.2.9', '192.0.2.36' ] );
            $browser->click( '#bgpsummary thead th:nth-child(1)' );
            $this->assertColumn( $browser, '#bgpsummary', 1, [ '192.0.2.36', '192.0.2.9' ] );

            $browser->click( '#protocol_details-pb_0001_as64496' );
            $this->waitForModal( $browser, '#protocol-info-modal' );
            $browser->assertSeeIn( '#title_p_name', 'pb_0001_as64496' )
                ->assertSeeIn( '#p_description', 'AS64496 - Example' )
                ->assertSeeIn( '#p_import_limit', '1000' )
                ->assertSeeIn( '#p_routes_exported', '7' )
                ->assertSeeIn( '#p_import_updates_received', '5' )
                ->assertSeeIn( '#p_neighbor_capabilities', 'refresh AS4' )
                ->assertSeeIn( '#p_bgp_session', 'external route-server' )
                ->click( '#protocol-info-modal .btn-close' )
                ->waitUntilMissing( '#protocol-info-modal' );

            // a session that is down has less to show
            $browser->click( '#protocol_details-pb_0002_as64497' );
            $this->waitForModal( $browser, '#protocol-info-modal' );
            $browser->assertSeeIn( '#title_p_name', 'pb_0002_as64497' )
                ->assertSeeIn( '#p_routes_imported', '0' )
                ->assertSeeIn( '#p_neighbor_capabilities', 'n/a' )
                ->assertMissing( '#p_import_limit' );
        } );
    }

    public function testRoutes(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            foreach( [ 'table/t_0001_as64496', 'protocol/pb_0001_as64496' ] as $source ) {
                $browser->visit( '/lg/' . self::ROUTER . "/routes/{$source}" )
                    ->waitForText( '198.51.100.0/24' );
                $this->assertColumn( $browser, '#routes', 1, [ '9.0.0.0/8', '198.51.100.0/24', '203.0.113.0/24' ] );

                // from the network itself, and from the button
                foreach( [ 'td:first-child a', 'td:last-child a' ] as $link ) {
                    $browser->click( "#routes tbody tr:last-child {$link}" )
                        ->waitForTextIn( self::DETAILS, 'NOT PRIMARY' );
                    $this->waitForModal( $browser, self::DETAILS );
                    $browser->assertSeeIn( self::DETAILS, '203.0.113.0/24' )
                        ->click( self::DETAILS . ' .btn-close' )
                        ->waitUntilMissing( self::DETAILS );
                }
            }
        } );
    }

    public function testRouteSearch(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/lg/' . self::ROUTER . '/route-search' );
            $options = fn(): array => $browser->script( "return [ ...document.querySelectorAll( '#source option' ) ].map( o => o.value ).filter( Boolean );" )[ 0 ];

            $this->assertSame( [ 'master4', 't_0001_as64496' ], $options() );
            $browser->assertSelected( '#source', 'master4' )
                ->assertSeeIn( '#select2-source-container', 'master4' );

            // nothing happens without an address
            $browser->click( '#submit' )->pause( 200 )->assertMissing( self::DETAILS );

            $browser->type( '#net', '203.0.113.0/24' );
            $this->searchFindsTheRoute( $browser );

            $browser->radio( 'source_selector', 'protocol' );
            $this->assertSame( [ 'pb_0001_as64496', 'pb_0002_as64497' ], $options() );
            $this->searchFindsTheRoute( $browser );

            $browser->radio( 'source_selector', 'table' );
            $this->assertSame( [ 'master4', 't_0001_as64496' ], $options() );
            $browser->assertSelected( '#source', 'master4' );
        } );
    }

    private function searchFindsTheRoute( Browser $browser ): void
    {
        $browser->click( '#submit' )
            ->waitForTextIn( self::DETAILS, '203.0.113.0/24' );
        $this->waitForModal( $browser, self::DETAILS );
        $browser->click( self::DETAILS . ' .btn-close' )
            ->waitUntilMissing( self::DETAILS );
    }

    /**
     * @param list<string> $expected
     */
    private function assertColumn( Browser $browser, string $table, int $column, array $expected ): void
    {
        $actual = fn(): array => $browser->script( "return [ ...document.querySelectorAll( '{$table} tbody tr td:nth-child({$column})' ) ].map( td => td.innerText.trim() );" )[ 0 ];
        for( $i = 0; $i < 20 && $actual() !== $expected; $i++ ) {
            $browser->pause( 50 ); // sorting takes a moment
        }
        $this->assertSame( $expected, $actual() );
    }
}

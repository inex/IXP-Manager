<?php
/*
 * Copyright (C) 2009 - 2025 Internet Neutral Exchange Association Company Limited By Guarantee.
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


use Illuminate\Support\Facades\File;
use IXP\Models\Router;

use Laravel\Dusk\Browser;

use Symfony\Component\Process\Process;

use Tests\DuskTestCase;
use Tests\Trait\FillsForms;
use Tests\Trait\ModifiesEnv;
use Throwable;

/**
 * Test router Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2025 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class RouterControllerTest extends DuskTestCase
{
    use FillsForms;
    use ModifiesEnv;

    private const string ROUTER_API_DIR = 'framework/testing/router-api';

    private ?Process $routerApi = null;

    #[\Override]
    protected function tearDown(): void
    {
        $this->routerApi?->stop();
        File::deleteDirectory( storage_path( self::ROUTER_API_DIR ) );
        parent::tearDown();
    }

    /**
     * Test router controller - add, edit, make changes, delete
     *
     * @return void
     *
     * @throws Throwable
     */
    public function testAdd(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visit( route( 'router@create' ) )
                ->assertSee( 'Handle' );

            // 1. test add
            $browser->type( 'handle', 'aaa-dusk-ci-test' )
                ->select( 'vlan_id', '2' )
                ->select( 'protocol', '6' )
                ->select( 'type', '1' )
                ->type( 'name', 'Travis CI Test' )
                ->type( 'shortname', 'citest' )
                ->type( 'router_id', '192.0.2.1' )
                ->type( 'peering_ip', '2001:db8::1' )
                ->type( 'asn', '65544' )
                ->select( 'software', 1 )
                ->type( 'software_version', '2.0.4' )
                ->type( 'operating_system', 'Ubuntu Linux' )
                ->type( 'operating_system_version', '18.04 LTS' )
                ->type( 'mgmt_host', '192.0.2.1' )
                ->select( 'api_type', 1 )
                ->type( 'api', 'https://api.example.com' )
                ->select( 'lg_access', 2 )
                ->check( 'quarantine' )
                ->check( 'bgp_lc' );

            $browser->driver->executeScript( 'window.scrollTo(0, 3000);' );

            $browser->check( 'rpki' )
                ->check( 'skip_md5' )
                ->type( 'template', 'api/v4/router/server/bird/standard' )
                ->press( 'Create' )
                ->waitForLocation( route( 'router@list' ) )
                ->assertSee( 'Router created' );

            /** @var Router $router */
            $router = Router::whereHandle( 'aaa-dusk-ci-test' )->get()->first();

            // 2. test added data in database against expected values
            $this->assertInstanceOf( Router::class, $router );
            $this->assertEquals( 'aaa-dusk-ci-test', $router->handle );
            $this->assertEquals( '2', $router->vlan_id );
            $this->assertEquals( '6', $router->protocol );
            $this->assertEquals( '1', $router->type );
            $this->assertEquals( 'Travis CI Test', $router->name );
            $this->assertEquals( 'citest', $router->shortname );
            $this->assertEquals( '192.0.2.1', $router->router_id );
            $this->assertEquals( '2001:db8::1', $router->peering_ip );
            $this->assertEquals( '65544', $router->asn );
            $this->assertEquals( '1', $router->software );
            $this->assertEquals( '2.0.4', $router->software_version );
            $this->assertEquals( 'Ubuntu Linux', $router->operating_system );
            $this->assertEquals( '18.04 LTS', $router->operating_system_version );
            $this->assertEquals( '192.0.2.1', $router->mgmt_host );
            $this->assertEquals( '1', $router->api_type );
            $this->assertEquals( 'https://api.example.com', $router->api );
            $this->assertEquals( '2', $router->lg_access );
            $this->assertEquals( true, $router->quarantine );
            $this->assertEquals( true, $router->bgp_lc );
            $this->assertEquals( true, $router->rpki );
            $this->assertEquals( true, $router->skip_md5 );
            $this->assertEquals( 'api/v4/router/server/bird/standard', $router->template );

            // 3. browse to edit router object: $browser->visit( route( 'router@edit'/' . $router->getId() )
            $browser->visit( route( 'router@edit', $router->id ) );

            // 4. test that form contains settings as above using assertChecked(), assertNotChecked(), assertSelected(), assertInputValue, ...
            $browser->assertInputValue( 'handle', 'aaa-dusk-ci-test' )
                ->assertSelected( 'vlan_id', '2' )
                ->assertSelected( 'protocol', '6' )
                ->assertSelected( 'type', '1' )
                ->assertInputValue( 'name', 'Travis CI Test' )
                ->assertInputValue( 'shortname', 'citest' )
                ->assertInputValue( 'router_id', '192.0.2.1' )
                ->assertInputValue( 'peering_ip', '2001:db8::1' )
                ->assertInputValue( 'asn', '65544' )
                ->assertSelected( 'software', '1' )
                ->assertInputValue( 'software_version', '2.0.4' )
                ->assertInputValue( 'operating_system', 'Ubuntu Linux' )
                ->assertInputValue( 'operating_system_version', '18.04 LTS' )
                ->assertInputValue( 'mgmt_host', '192.0.2.1' )
                ->assertSelected( 'api_type', '1' )
                ->assertInputValue( 'api', 'https://api.example.com' )
                ->assertSelected( 'lg_access', '2' )
                ->assertChecked( 'quarantine' )
                ->assertChecked( 'bgp_lc' )
                ->assertChecked( 'rpki' )
                ->assertChecked( 'skip_md5' )
                ->assertInputValue( 'template', 'api/v4/router/server/bird/standard' );

            // 5. uncheck checkboxes, change selects and values, ->press('Save Changes'), assertPathIs(....)  (repeat 1)
            $browser->select( 'vlan_id', '1' )
                ->select( 'protocol', '4' )
                ->select( 'type', '2' )
                ->type( 'name', 'Travis CI Test 2' )
                ->type( 'shortname', 'citest2' )
                ->type( 'router_id', '192.0.2.20' )
                ->type( 'peering_ip', '192.0.2.21' )
                ->type( 'asn', '65545' )
                ->select( 'software', '2' )
                ->type( 'software_version', '1.6.4' )
                ->type( 'operating_system', 'FreeBSD' )
                ->type( 'operating_system_version', '11.4' )
                ->type( 'mgmt_host', '192.0.2.10' )
                ->select( 'api_type', '0' )
                ->type( 'api', 'https://api2.example.com' )
                ->select( 'lg_access', '1' );

            $browser->driver->executeScript( 'window.scrollTo(0, 3000);' );

            $browser->uncheck( 'quarantine' )
                ->uncheck( 'bgp_lc' )
                ->uncheck( 'rpki' )
                ->uncheck( 'skip_md5' )
                ->type( 'template', 'api/v4/router/as112/bird/standard' )
                ->press( 'Save Changes' )
                ->waitForLocation( route( 'router@list' ) );


            // 6. repeat database load and database object check for new values (repeat 2)
            $router->refresh();

            $this->assertInstanceOf( Router::class, $router );
            $this->assertEquals( 'aaa-dusk-ci-test', $router->handle );
            $this->assertEquals( '1', $router->vlan_id );
            $this->assertEquals( '4', $router->protocol );
            $this->assertEquals( '2', $router->type );
            $this->assertEquals( 'Travis CI Test 2', $router->name );
            $this->assertEquals( 'citest2', $router->shortname );
            $this->assertEquals( '192.0.2.20', $router->router_id );
            $this->assertEquals( '192.0.2.21', $router->peering_ip );
            $this->assertEquals( '65545', $router->asn );
            $this->assertEquals( '2', $router->software );
            $this->assertEquals( '1.6.4', $router->software_version );
            $this->assertEquals( 'FreeBSD', $router->operating_system );
            $this->assertEquals( '11.4', $router->operating_system_version );
            $this->assertEquals( '192.0.2.10', $router->mgmt_host );
            $this->assertEquals( '0', $router->api_type );
            $this->assertEquals( 'https://api2.example.com', $router->api );
            $this->assertEquals( '1', $router->lg_access );
            $this->assertEquals( false, $router->quarantine );
            $this->assertEquals( false, $router->bgp_lc );
            $this->assertEquals( false, $router->rpki );
            $this->assertEquals( false, $router->skip_md5 );
            $this->assertEquals( 'api/v4/router/as112/bird/standard', $router->template );


            // 7. edit again and assert that all checkboxes are unchecked and assert select values are as expected
            $browser->visit( route( 'router@edit', $router->id ) )
                ->assertSee( 'Handle' );

            $browser->assertSelected( 'vlan_id', '1' )
                ->assertSelected( 'protocol', '4' )
                ->assertSelected( 'type', '2' )
                ->assertSelected( 'software', '2' )
                ->assertSelected( 'api_type', '0' )
                ->assertSelected( 'lg_access', '1' )
                ->assertNotChecked( 'quarantine' )
                ->assertNotChecked( 'bgp_lc' )
                ->assertNotChecked( 'rpki' )
                ->assertNotChecked( 'skip_md5' );

            $browser->driver->executeScript( 'window.scrollTo(0, 3000);' );

            // 8. submit with no changes and verify no changes in database
            $browser->press( 'Save Changes' )
                ->waitForLocation( route( 'router@list' ) );

            // . repeat database load and database object check for new values (repeat 2)
            $router->refresh();

            $this->assertInstanceOf( Router::class, $router );
            $this->assertEquals( 'aaa-dusk-ci-test', $router->handle );
            $this->assertEquals( '1', $router->vlan_id );
            $this->assertEquals( '4', $router->protocol );
            $this->assertEquals( '2', $router->type );
            $this->assertEquals( 'Travis CI Test 2', $router->name );
            $this->assertEquals( 'citest2', $router->shortname );
            $this->assertEquals( '192.0.2.20', $router->router_id );
            $this->assertEquals( '192.0.2.21', $router->peering_ip );
            $this->assertEquals( '65545', $router->asn );
            $this->assertEquals( '2', $router->software );
            $this->assertEquals( '1.6.4', $router->software_version );
            $this->assertEquals( 'FreeBSD', $router->operating_system );
            $this->assertEquals( '11.4', $router->operating_system_version );
            $this->assertEquals( '192.0.2.10', $router->mgmt_host );
            $this->assertEquals( '0', $router->api_type );
            $this->assertEquals( 'https://api2.example.com', $router->api );
            $this->assertEquals( '1', $router->lg_access );
            $this->assertEquals( false, $router->quarantine );
            $this->assertEquals( false, $router->bgp_lc );
            $this->assertEquals( false, $router->rpki );
            $this->assertEquals( false, $router->skip_md5 );
            $this->assertEquals( 'api/v4/router/as112/bird/standard', $router->template );

            // 9. edit again and check all checkboxes and submit
            $browser->visit( route( 'router@edit', $router->id ) )
                ->assertSee( 'Handle' );

            $browser->driver->executeScript( 'window.scrollTo(0, 3000);' );

            $browser->check( 'quarantine' )
                ->check( 'bgp_lc' )
                ->check( 'rpki' )
                ->check( 'skip_md5' )
                ->press( 'Save Changes' )
                ->waitForLocation( route( 'router@list' ) );


            // 10. verify checkbox bool elements in database are all true
            $router->refresh();

            $this->assertEquals( true, $router->quarantine );
            $this->assertEquals( true, $router->bgp_lc );
            $this->assertEquals( true, $router->rpki );
            $this->assertEquals( true, $router->skip_md5 );

            // 11. delete the router in the UI and verify via success message text and location
            $browser->visit( route( 'router@list' ) )
                ->pause( 500 )
                ->click( 'a[href$="/router/view/' . $router->id . '"] + button' )
                ->press( '#btn-delete-' . $router->id )
                ->waitForText( 'Do you want to delete this router' )
                ->press( 'Delete Router' );

            $browser->waitForText( 'Router deleted.' );

            // 12. do a D2EM findOneBy and verify false/null
            $this->assertEquals( null, Router::whereHandle( 'aaa-dusk-ci-test' )->get()->first() );
        } );
    }

    public function testPauseResumeAndResetTimestamps(): void
    {
        $router = Router::whereHandle( 'rs1-lan1-ipv4' )->firstOrFail();
        $router->last_update_started = now()->subMinutes( 10 );
        $router->save();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $router ): void {
            $others = $this->rows( Router::class, $router->id );
            $before = $this->rowWithoutTimestamp( $router->refresh() );

            // nothing changes if they close the dialog
            $this->findRouter( $browser, $router );
            $browser->assertSeeIn( '#router-list', '10 minutes ago' )
                ->assertVisible( '#router-list .badge-danger .fa-cog' );
            $this->openAction( $browser, $router, 'pause' );
            $browser->press( 'Close' )
                ->waitUntilMissing( '.bootbox' );
            $this->assertSame( $before, $this->rowWithoutTimestamp( $router->refresh() ) );

            $this->confirmAction( $browser, $router, 'pause', 'Pause', "Automatic updates for router {$router->handle} paused." );
            $this->assertEquals( [ ...$before, 'pause_updates' => 1 ], $this->rowWithoutTimestamp( $router->refresh() ) );

            // it can be resumed from the menu, or by clicking the paused badge
            $this->findRouter( $browser, $router );
            $browser->assertVisible( '#router-list .badge-warning .fa-pause' );
            $this->confirmAction( $browser, $router, 'resume', 'Resume', "Automatic updates for router {$router->handle} resumed." );
            $this->assertEquals( $before, $this->rowWithoutTimestamp( $router->refresh() ) );

            $router->pause_updates = true;
            $router->save();
            $this->findRouter( $browser, $router );
            $browser->click( '#router-list a.badge-warning' );
            $this->confirmDialog( $browser, 'Resume', "Automatic updates for router {$router->handle} resumed." );
            $this->assertEquals( $before, $this->rowWithoutTimestamp( $router->refresh() ) );

            $this->findRouter( $browser, $router );
            $browser->assertMissing( '#router-list .badge-warning' );
            $this->confirmAction( $browser, $router, 'reset-ts', 'Reset', "Update timestamps for router {$router->handle} set to null." );
            $this->assertEquals( [ ...$before, 'last_update_started' => null, 'last_updated' => null ], $this->rowWithoutTimestamp( $router->refresh() ) );
            $this->findRouter( $browser, $router );
            $browser->assertSeeIn( '#router-list', '(unknown)' );

            $this->assertSame( $others, $this->rows( Router::class, $router->id ) );
        } );
    }

    public function testLiveStatus(): void
    {
        $this->overrideEnv( [ 'IXP_FE_FRONTEND_DISABLED_LOOKING_GLASS' => 'false' ] );

        $api = $this->startRouterApi( [
            'good/status'        => [ 'api' => [ 'version' => '1.2.3' ], 'status' => [ 'version' => '2.17.1', 'last_reconfig' => '2026-01-02T03:04:05+00:00', 'last_reboot' => '2025-12-01T10:00:00+00:00' ] ],
            'good/protocols/bgp' => [ 'protocols' => [ 'pb_0001' => [ 'state' => 'up' ], 'pb_0002' => [ 'state' => 'up' ], 'pb_0003' => [ 'state' => 'start' ] ] ],
            'half/status'        => [ 'api' => [ 'version' => '1.2.0' ], 'status' => [ 'version' => '<b id="injected">3</b>', 'last_reconfig' => '2026-01-02T03:04:05+00:00', 'last_reboot' => '2025-12-01T10:00:00+00:00' ] ],
        ] );
        Router::query()->update( [ 'api_type' => Router::API_TYPE_NONE ] );
        foreach( [ 'rs1-lan1-ipv4' => 'good', 'rs1-lan1-ipv6' => 'half', 'rc1-lan1-ipv4' => 'missing' ] as $handle => $path ) {
            Router::whereHandle( $handle )->update( [ 'api_type' => Router::API_TYPE_BIRDSEYE, 'api' => $api . '/' . $path ] );
        }

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $routers = $this->rows( Router::class );

            $browser->visit( '/admin/router/status' )
                ->waitForText( 'Fetched 2 of 3 router details with 1 errors.' )
                ->waitForTextIn( '#rs1-lan1-ipv4-bgp-sessions', '3' )
                ->waitForTextIn( '#rs1-lan1-ipv6-bgp-sessions', 'Error' )
                ->assertSeeIn( '#rs1-lan1-ipv4-bgp-sessions-up', '2' )
                ->assertSeeIn( '#rs1-lan1-ipv4-version', '2.17.1' )
                ->assertSeeIn( '#rs1-lan1-ipv4-api-version', '1.2.3' )
                ->assertSeeIn( '#rs1-lan1-ipv4-last-updated', '2026-01-02 03:04:05' )
                ->assertSeeIn( '#rs1-lan1-ipv4-last-reboot', '2025-12-01 10:00:00' )
                ->assertSeeIn( '#rc1-lan1-ipv4-version', 'Error' )
                ->assertSeeIn( '#rc1-lan1-ipv6-version', 'No API access.' )
                ->assertVisible( '#fetched-alert.alert-danger' )
                ->assertSeeIn( '#daemon-stats', '2.17.1:' )
                ->assertMissing( '#injected' );

            $this->assertSame( $routers, $this->rows( Router::class ) );
        } );
    }

    public function testLiveStatusIfNoRouterHasAnApi(): void
    {
        $this->overrideEnv( [ 'IXP_FE_FRONTEND_DISABLED_LOOKING_GLASS' => 'false' ] );
        Router::query()->update( [ 'api_type' => Router::API_TYPE_NONE ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/router/status' )
                ->waitFor( '#router-list_wrapper' )
                ->assertSee( 'Fetched 0 of 0 router details with 0 errors.' )
                ->pause( 500 )
                ->assertSee( 'Fetched 0 of 0 router details with 0 errors.' );
        } );
    }

    public function testLiveStatusIfLookingGlassIsDisabled(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/router/status' )
                ->assertSee( 'the looking glass functionality is currently disabled' )
                ->assertMissing( '#router-list' );
        } );
    }

    /**
     * Search for the router, which also draws the table again for each letter.
     */
    private function findRouter( Browser $browser, Router $router ): void
    {
        $browser->visit( '/admin/router/list' )
            ->waitFor( '#router-list_wrapper' )
            ->type( 'dt-search-input', "\"{$router->peering_ip}\"" )
            ->waitUntil( "document.querySelectorAll( '#router-list tbody tr' ).length < 5" )
            ->assertVisible( "#router-list a[href$='/router/view/{$router->id}']" );
    }

    private function openAction( Browser $browser, Router $router, string $action ): void
    {
        $browser->click( "#router-list a[href$='/router/view/{$router->id}'] + button" )
            ->waitFor( ".dropdown-menu.show .btn-{$action}" )
            ->click( ".dropdown-menu.show .btn-{$action}" );
        $this->waitForModal( $browser, '.bootbox' );
        $this->assertCount( 1, $browser->elements( '.bootbox' ), 'One dialog opens' );
    }

    private function confirmAction( Browser $browser, Router $router, string $action, string $button, string $message ): void
    {
        $this->findRouter( $browser, $router );
        $this->openAction( $browser, $router, $action );
        $this->confirmDialog( $browser, $button, $message );
    }

    private function confirmDialog( Browser $browser, string $button, string $message ): void
    {
        $this->waitForModal( $browser, '.bootbox' );
        $browser->waitForReload( fn( Browser $browser ) => $browser->press( $button ) )
            ->waitForText( $message )
            ->assertPathIs( '/admin/router/list' );
    }

    /**
     * Serve canned answers as a router's API would.
     *
     * @param array<string, array> $answers keyed by path
     *
     * @return string its URL
     */
    private function startRouterApi( array $answers ): string
    {
        $dir = storage_path( self::ROUTER_API_DIR );
        foreach( $answers as $path => $answer ) {
            @mkdir( dirname( "$dir/$path" ), 0777, true );
            file_put_contents( "$dir/$path", json_encode( $answer ) );
        }

        // let the system pick a free port
        $socket = stream_socket_server( 'tcp://127.0.0.1:0' );
        $host   = stream_socket_get_name( $socket, false );
        fclose( $socket );

        $this->routerApi = new Process( [ PHP_BINARY, '-S', $host, '-t', $dir ], timeout: null );
        $this->routerApi->disableOutput();
        $this->routerApi->start();
        for( $i = 0; $i < 50 && !@file_get_contents( "http://$host/good/status" ); $i++ ) {
            usleep( 100_000 );
        }

        return "http://$host";
    }
}

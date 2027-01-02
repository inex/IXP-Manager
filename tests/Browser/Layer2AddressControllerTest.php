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

use Illuminate\Support\Collection;
use IXP\Models\Layer2Address;
use IXP\Models\VlanInterface;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;
use Tests\Trait\ModifiesEnv;

class Layer2AddressControllerTest extends DuskTestCase
{
    use FillsForms;
    use ModifiesEnv;

    /** Belongs to the customer of imcustadmin, and is on VLAN 1 */
    private const int VLI_ID = 6;

    /** Another customer's interface on VLAN 1 */
    private const int OTHER_CUSTOMERS_VLI_ID = 1;

    public function testCustomerManagesTheirAddresses(): void
    {
        $this->overrideEnv( [
            'IXP_FE_LAYER2_ADDRESSES_CUST_CAN_EDIT'             => 'true',
            'IXP_FE_LAYER2_ADDRESSES_CUST_PARAMS_MIN_ADDRESSES' => '1',
            'IXP_FE_LAYER2_ADDRESSES_CUST_PARAMS_MAX_ADDRESSES' => '2',
        ] );
        Layer2Address::create( [ 'mac' => '00005e0053aa', 'vlan_interface_id' => self::OTHER_CUSTOMERS_VLI_ID ] );

        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $vlis = $this->rows( VlanInterface::class );
            $page = '/layer2-address/vlan-interface/' . self::VLI_ID;

            $browser->visit( '/dashboard/ports' )
                ->waitFor( '#ports.show' )
                ->click( "#ports a[href$='{$page}']" )
                ->waitForLocation( $page )
                ->waitFor( '#layer-2-interface-list' )
                ->assertMissing( '[data-ixp-confirm]' );

            // add up to the most allowed, with what is refused changing nothing
            $this->addMac( $browser, 'nonsense', 'Invalid or missing MAC addresses' );
            $this->addMac( $browser, '00:00:5e:00:53:aa', 'The MAC address already exists within this IXP VLAN' );
            $this->assertMacs( [] );
            $this->addMac( $browser, '00:00:5E:00:53:01', 'MAC address created.' );
            $browser->assertSeeIn( '#layer-2-interface-list', '00:00:5e:00:53:01' )
                ->assertMissing( '[data-ixp-confirm]' );
            $this->assertMacs( [ '00005e005301' ] );

            $this->addMac( $browser, '0000.5e00.5302', 'MAC address created.' );
            $browser->assertSee( 'You have reached the maximum number of allowed MAC addresses' )
                ->assertMissing( '#add-l2a' );
            $this->assertMacs( [ '00005e005301', '00005e005302' ] );

            // delete down to the fewest allowed
            $this->deleteMac( $browser, '00005e005301' );
            $browser->assertDontSeeIn( '#layer-2-interface-list', '00:00:5e:00:53:01' )
                ->assertMissing( '[data-ixp-confirm]' )
                ->assertVisible( '#add-l2a' );
            $this->assertMacs( [ '00005e005302' ] );

            // nothing else changed
            $this->assertSame( $vlis, $this->rows( VlanInterface::class ) );
            $this->assertSame( [ '00005e0053aa' ], $this->macs( self::OTHER_CUSTOMERS_VLI_ID ) );

            // the lists of everyone's addresses are not for customers
            $browser->visit( '/admin/layer2-address/list' )
                ->assertDontSee( '00005e0053aa' )
                ->assertPathIsNot( '/admin/layer2-address/list' );
        } );
    }

    public function testSuperuserManagesAddresses(): void
    {
        $other = Layer2Address::create( [ 'mac' => '00005e0053aa', 'vlan_interface_id' => self::OTHER_CUSTOMERS_VLI_ID ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $other ): void {
            $vlis   = $this->rows( VlanInterface::class );
            $before = $this->rowWithoutTimestamp( $other->refresh() );

            $browser->visit( '/admin/layer2-address/vlan-interface/' . self::VLI_ID )
                ->waitFor( '#layer-2-interface-list' );

            $this->openPrompt( $browser );
            $browser->type( self::DIALOG_INPUT, '00005e005301' )
                ->click( self::DIALOG_CANCEL )
                ->waitUntilMissing( self::DIALOG );
            $this->assertMacs( [] );

            $this->addMac( $browser, '', 'Invalid or missing MAC addresses' );
            $this->addMac( $browser, '00-00-5E-00-53-01', 'MAC address created.' );
            $this->addMac( $browser, '00005e005302', 'MAC address created.' );
            $this->addMac( $browser, '0000.5e00.5303', 'MAC address created.' );
            $this->addMac( $browser, '00005e005303', 'The MAC address already exists within this IXP VLAN' );
            $browser->assertSeeIn( '#layer-2-interface-list', '00:00:5e:00:53:03' );
            $this->assertMacs( [ '00005e005301', '00005e005302', '00005e005303' ] );

            $browser->click( $this->deleteButton( '00005e005302' ) );
            $this->waitForDialog( $browser );
            $browser->click( self::DIALOG_CANCEL )
                ->waitUntilMissing( self::DIALOG );
            $this->assertMacs( [ '00005e005301', '00005e005302', '00005e005303' ] );

            $this->deleteMac( $browser, '00005e005302' );
            $this->assertMacs( [ '00005e005301', '00005e005303' ] );

            $this->assertSame( $vlis, $this->rows( VlanInterface::class ) );
            $this->assertSame( $before, $this->rowWithoutTimestamp( $other->refresh() ) );
        } );
    }

    /**
     * Addresses can be copied in different formats, wherever they are in the list.
     */
    public function testCopyFromTheList(): void
    {
        foreach( range( 1, 25 ) as $i ) {
            Layer2Address::create( [ 'mac' => sprintf( '00005e0053%02x', $i ), 'vlan_interface_id' => self::VLI_ID ] );
        }

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->driver->executeCustomCommand( '/session/:sessionId/goog/cdp/execute', 'POST', [
                'cmd'    => 'Browser.grantPermissions',
                'params' => [ 'permissions' => [ 'clipboardReadWrite', 'clipboardSanitizedWrite' ] ],
            ] );

            $browser->visit( '/admin/layer2-address/list' )
                ->waitFor( '#table-list_wrapper' );

            $this->copyAll( $browser, '00005e005301', [ '00005e005301', '00:00:5e:00:53:01', '0000.5e00.5301', '00-00-5e-00-53-01' ], false );

            // on a site without https, browsers have no navigator.clipboard
            $browser->visit( '/admin/layer2-address/list' )
                ->waitFor( '#table-list_wrapper' )
                ->script( "window.ixpClipboard = navigator.clipboard; Object.defineProperty( navigator, 'clipboard', { value: undefined } );" );
            $this->copyAll( $browser, '00005e005301', [ '00005e005301', '00:00:5e:00:53:01', '0000.5e00.5301', '00-00-5e-00-53-01' ], false );

            // the last choice is kept
            $browser->click( '.dt-paging .page-link.next' )
                ->waitForText( '00005e005319' );
            $this->copyAll( $browser, '00005e005319', [ '00005e005319', '00:00:5e:00:53:19', '0000.5e00.5319', '00-00-5e-00-53-19' ], true );
        } );
    }

    /**
     * Open the popup for an address, and copy each of its formats in the case it opens in and then in the other.
     */
    private function copyAll( Browser $browser, string $mac, array $formats, bool $opensInUpperCase ): void
    {
        $browser->click( ".btn-view-l2a[data-object-mac='{$mac}']" );
        $this->waitForModal( $browser, '#notes-modal' );

        $upper = array_map( strtoupper( ... ), $formats );
        $this->assertSame( $opensInUpperCase ? $upper : $formats, $this->copied( $browser ) );
        $browser->click( '#notes-modal-btn-case' );
        $this->assertSame( $opensInUpperCase ? $formats : $upper, $this->copied( $browser ) );

        $browser->click( '#notes-modal-btn-cancel' )
            ->waitUntilMissing( '#notes-modal' )
            ->waitUntil( "!document.body.classList.contains( 'modal-open' )" ); // the page can't scroll until then
    }

    private function copied( Browser $browser ): array
    {
        return Collection::make( [ 'mac', 'mac-comma', 'mac-dot', 'mac-dash' ] )
            ->map( function( string $button ) use ( $browser ): string {
                $browser->click( '#btn-copy-' . $button );
                return $browser->driver->executeAsyncScript( '( window.ixpClipboard ?? navigator.clipboard ).readText().then( arguments[0], e => arguments[0]( String( e ) ) );' );
            } )
            ->all();
    }

    private function openPrompt( Browser $browser ): void
    {
        $browser->click( '#add-l2a' );
        $this->waitForDialog( $browser );
    }

    private function addMac( Browser $browser, string $mac, string $message ): void
    {
        $this->openPrompt( $browser );
        $browser->type( self::DIALOG_INPUT, $mac )
            ->waitForReload( fn( Browser $browser ) => $browser->click( self::DIALOG_ACCEPT ) )
            ->waitForText( $message )
            ->waitFor( '#layer-2-interface-list' );
    }

    private function deleteMac( Browser $browser, string $mac ): void
    {
        $browser->click( $this->deleteButton( $mac ) );
        $this->waitForDialog( $browser );
        $browser->waitForReload( fn( Browser $browser ) => $browser->click( self::DIALOG_ACCEPT ) )
            ->waitForText( 'MAC address deleted.' )
            ->waitFor( '#layer-2-interface-list' );
    }

    private function deleteButton( string $mac ): string
    {
        return "[data-ixp-confirm][data-object-id='" . Layer2Address::where( [ 'mac' => $mac, 'vlan_interface_id' => self::VLI_ID ] )->firstOrFail()->id . "']";
    }

    private function assertMacs( array $macs ): void
    {
        $this->assertSame( $macs, $this->macs( self::VLI_ID ) );
    }

    private function macs( int $vli ): array
    {
        return Layer2Address::where( 'vlan_interface_id', $vli )->orderBy( 'mac' )->pluck( 'mac' )->all();
    }
}

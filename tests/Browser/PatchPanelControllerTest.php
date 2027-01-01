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

use Illuminate\Support\Carbon;
use IXP\Models\Cabinet;
use IXP\Models\PatchPanel;
use IXP\Models\PatchPanelPort;
use IXP\Models\PatchPanelPortHistory;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\CreatesPatchPanels;

class PatchPanelControllerTest extends DuskTestCase
{
    use CreatesPatchPanels;

    /**
     * Test Patch Panel create/list/edit, and that patch panel cannot be deactivated when a port is in use
     *
     * @throws \Throwable
     */
    public function testAddRemoveAndEdit(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            // Go to patch panel list page
            $browser->visit( route( "patch-panel@list" ) )
                ->waitForText( "Patch Panels (Active Only)" )
                ->assertSee( "Show Inactive" )
            ;

            // No patch panels in test DB so far
            $initialRows = $browser->elements( '#patch-panel-list tbody tr' );
            $this->assertDatabaseCount(PatchPanel::class, 0);
            $this->assertCount( 0, $initialRows );

            $this->assertDatabaseCount(Cabinet::class, 1);

            // Page won't have any patch panels in table, will warn as much and have a create link
            $browser->assertSee("No active patch panels exist.")
                ->assertSee("Create one...");

            // Go to patch panel create page
            $browser
                ->clickLink("Create one...")
                ->waitForLocation( route("patch-panel@create" ) )
                ->assertSee( "Patch Panels / Create" )
                ->pause(200)
            ;

            $today = Carbon::today()->format('Y-m-d');

            // JS magic afoot on the create page... Test for the side effect. Then reset everything and test how we'd like.
            $this->assertEquals(
                "PP Fac1 Rack1Test-F1-R1-A",
                $browser
                    ->type("name", "PP Fac1 Rack1")
                    ->type("colo_reference", "Test-F1-R1-A")
                    ->inputValue("colo_reference")
            );

            // Reset that so we can proceed with the test
            $browser->clear("colo_reference")
                ->clear("name");

            // Enter colo_reference before name so we avoid the messing around, check they are as we expect
            $browser
                ->type("colo_reference", "Test-F1-R1-A")
                ->type("name", "PP Fac1 Rack1")
            ;
            $this->assertEquals("Test-F1-R1-A", $browser->inputValue("colo_reference"));
            $this->assertEquals("PP Fac1 Rack1", $browser->inputValue("name"));

            // Fill out rest of Create Patch Panel form, and submit.
            $browser->select("cabinet_id", 1)
                ->select("mounted_at", PatchPanel::MOUNTED_AT_FRONT)
                ->type("u_position", "2")
                ->select("cable_type", PatchPanel::CABLE_TYPE_SMF)
                ->select("connector_type", PatchPanel::CONNECTOR_TYPE_LC)
                ->type("numberOfPorts", '24')
                ->type("port_prefix", "test_prefix")
                ->select("chargeable", PatchPanelPort::CHARGEABLE_YES)
                ->press("Today")
                ->select("colo_pp_type", PatchPanel::COLO_PP_TYPE_SIMPLEX)
                ->assertChecked('active')
                ->press("Create")
                ->waitForText("Patch Panel Port - PP Fac1 Rack1")
            ;

            // Test particulars in the database
            $pp = PatchPanel::orderBy('id', 'desc')->limit(1)->first();
            $this->assertEquals("PP Fac1 Rack1", $pp->name);
            $this->assertEquals("Test-F1-R1-A", $pp->colo_reference);
            $this->assertEquals(1, $pp->cabinet_id);
            $this->assertEquals(PatchPanel::MOUNTED_AT_FRONT, $pp->mounted_at);
            $this->assertEquals(2, $pp->u_position);
            $this->assertEquals(PatchPanel::CABLE_TYPE_SMF, $pp->cable_type);
            $this->assertEquals(PatchPanel::CONNECTOR_TYPE_LC, $pp->connector_type);
            $this->assertEquals(24, $pp->patchPanelPorts()->count());
            $this->assertEquals("test_prefix", $pp->port_prefix);
            $this->assertEquals(PatchPanelPort::CHARGEABLE_YES, $pp->chargeable);
            $this->assertEquals($today, $pp->installation_date);
            $this->assertEquals(PatchPanel::COLO_PP_TYPE_SIMPLEX, $pp->colo_pp_type);
            $this->assertEquals(1, $pp->active);


            // Now go to Patch Panel edit, mark it inactive.
            $browser
                ->assertRouteIs('patch-panel-port@list-for-patch-panel', ['pp' => $pp])
                ->visit(route('patch-panel@edit' , [ 'pp' => $pp->id ]))
                ->assertSee("Patch Panels / Edit: " . $pp->name)
                ->assertChecked("active")
                ->uncheck("active")
                ->press("Save Changes");

            // TODO: could assert state is unchanged here?

            // Once redirected, our Patch Panel name has [Inactive] after it.
            $browser
                ->waitForRoute('patch-panel-port@list-for-patch-panel', ['pp' => $pp])
                ->assertSee( "Patch Panel Port" )
                ->assertSee( " - " .$pp->name . " [Inactive]" )
                ->assertSee( "Ports for " . $pp->name . " (Colo Ref: " . $pp->colo_reference . ")" )
            ;

            // Go and change the state of a Patch Panel Port to Connected. This is not available, so
            // changing Patch Panel active field will not be allowed.
            $ppp1 = $pp->patchPanelPorts()->first();

            $browser->visit(route("patch-panel-port@edit", [ 'ppp' => $ppp1->id ]))
                ->select("state", PatchPanelPort::STATE_CONNECTED)
                ->press("Save Changes")
                ->waitForRoute('patch-panel-port@list-for-patch-panel', ['pp' => $pp])
            ;
            // Frontend echoes the change we just made
            $stateText = $browser->text( '#table-ppp tbody tr:first-child td:nth-child(7) span' );
            $this->assertEquals(PatchPanelPort::$STATES[PatchPanelPort::STATE_CONNECTED], $stateText);

            // Try to make the Patch Panel active - we won't be allowed.
            $browser
                ->visit(route('patch-panel@edit' , [ 'pp' => $pp->id ]))
                ->assertSee("Patch Panels / Edit: " . $pp->name)
                ->assertNotChecked("active")
                ->check("active")
                ->press("Save Changes")
                ->waitForRoute('patch-panel@edit' , [ 'pp' => $pp->id ])
                ->assertSee( 'To make a patch panel active, all ports must be available for use.' )
                ->assertChecked("active")
            ;

            // Go back and change the port state to Available.
            $browser->visit(route("patch-panel-port@edit", [ 'ppp' => $ppp1->id ]))
                ->select("state", PatchPanelPort::STATE_AVAILABLE)
                ->press("Save Changes")
                ->waitForRoute('patch-panel-port@list-for-patch-panel', ['pp' => $pp])
            ;
            // Frontend echoes the change we just made
            $stateText = $browser->text( '#table-ppp tbody tr:first-child td:nth-child(7) span' );
            $this->assertEquals(PatchPanelPort::$STATES[PatchPanelPort::STATE_AVAILABLE], $stateText);

            // And now we can reactivate the Patch Panel.
            $browser
                ->visit( route( 'patch-panel@edit' , [ 'pp' => $pp->id ] ) )
                ->assertSee( "Patch Panels / Edit: " . $pp->name )
                ->assertNotChecked( "active" )
                ->check( "active" )
                ->press( "Save Changes" )
                ->waitForRoute( 'patch-panel-port@list-for-patch-panel', [ 'pp' => $pp ] )
                ->assertSee( "Patch Panel Port" )
                ->assertSee( " - " .$pp->name )
                ->assertDontSee( "[Inactive]" )
            ;
        } );
    }

    /**
     * Test that the location notes are saved as entered when adding and editing, and not changed by saving again
     *
     * @throws \Throwable
     */
    public function testLocationNotes(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $notes = "Row A & B, \"left\" of <rack 2>\n> it's *here*";

            $browser->visit( route( 'patch-panel@create' ) )
                ->type( 'colo_reference', 'COLO-1' )
                ->type( 'name', 'PP Notes' )
                ->select( 'cabinet_id', 1 )
                ->select( 'mounted_at', PatchPanel::MOUNTED_AT_FRONT )
                ->type( 'u_position', '2' )
                ->select( 'cable_type', PatchPanel::CABLE_TYPE_SMF )
                ->select( 'connector_type', PatchPanel::CONNECTOR_TYPE_LC )
                ->type( 'numberOfPorts', '4' )
                ->type( 'port_prefix', 'F' )
                ->press( 'Today' )
                ->type( 'location_notes', $notes )
                ->press( 'Create' )
                ->waitForText( 'Patch Panel Port - PP Notes' );

            $pp = PatchPanel::whereName( 'PP Notes' )->sole();
            $this->assertSame( $notes, str_replace( "\r\n", "\n", $pp->location_notes ) );
            $saved = $pp->getAttributes();

            $browser->visit( route( 'patch-panel@edit', $pp ) )
                ->assertInputValue( 'location_notes', $notes )
                ->press( 'Save Changes' )
                ->waitForText( 'Patch Panel Port - PP Notes' );
            $this->assertSame(
                array_diff_key( $saved, [ 'updated_at' => true ] ),
                array_diff_key( $pp->refresh()->getAttributes(), [ 'updated_at' => true ] )
            );

            $browser->visit( route( 'patch-panel@edit', $pp ) )
                ->clear( 'location_notes' )
                ->press( 'Save Changes' )
                ->waitForText( 'Patch Panel Port - PP Notes' );
            $this->assertSame( '', $pp->refresh()->location_notes );
        } );
    }

    /**
     * Test the actions that change all of a patch panel's unused ports at once
     *
     * @throws \Throwable
     */
    public function testChangeUnusedPorts(): void
    {
        $pp = $this->createPatchPanel( 5 );
        $this->port( $pp, 5 )->update( [ 'state' => PatchPanelPort::STATE_CONNECTED, 'customer_id' => 5 ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp ): void {
            $states = fn(): array => $pp->patchPanelPorts()->orderBy( 'number' )->pluck( 'state' )->all();

            $this->chooseUnusedPortsAction( $browser, 'Set duplex', 'Duplex' );
            $browser->waitForText( '2 unused port pair(s) set as duplex.' );
            $this->assertSame( $this->port( $pp, 1 )->id, $this->port( $pp, 2 )->duplex_master_id );
            $this->assertSame( $this->port( $pp, 3 )->id, $this->port( $pp, 4 )->duplex_master_id );

            $this->chooseUnusedPortsAction( $browser, 'Set duplex', 'Simplex' );
            $browser->waitForText( '2 unused port pair(s) set as simplex.' );
            $this->assertSame( 0, $pp->patchPanelPorts()->whereNotNull( 'duplex_master_id' )->count() );

            // port 5 is in use, so must never change
            $this->chooseUnusedPortsAction( $browser, 'Set status', 'Reserved' );
            $browser->waitForText( '4 unused port(s) set to Reserved.' );
            $this->assertSame( [ ...array_fill( 0, 4, PatchPanelPort::STATE_RESERVED ), PatchPanelPort::STATE_CONNECTED ], $states() );

            $this->port( $pp, 1 )->update( [ 'state' => PatchPanelPort::STATE_AVAILABLE ] );
            $this->chooseUnusedPortsAction( $browser, 'Set unreserved ports', 'Other' );
            $browser->waitForText( '1 unused unreserved port(s) set to Other.' );
            $this->assertSame( [ PatchPanelPort::STATE_OTHER, ...array_fill( 0, 3, PatchPanelPort::STATE_RESERVED ), PatchPanelPort::STATE_CONNECTED ], $states() );

            $this->chooseUnusedPortsAction( $browser, 'Set reserved ports', 'Available' );
            $browser->waitForText( '3 unused reserved port(s) set to Available.' );
            $this->assertSame( [ PatchPanelPort::STATE_OTHER, ...array_fill( 0, 3, PatchPanelPort::STATE_AVAILABLE ), PatchPanelPort::STATE_CONNECTED ], $states() );
        } );
    }

    /**
     * Test deactivating, reactivating and expunging a patch panel from the list
     *
     * @throws \Throwable
     */
    public function testDeactivateAndExpunge(): void
    {
        $pp   = $this->createPatchPanel();
        $port = $this->port( $pp, 1 );
        $port->update( [ 'state' => PatchPanelPort::STATE_CONNECTED, 'customer_id' => 5 ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $port ): void {
            // refused while a port is in use
            $this->changeActiveStatus( $browser, 'patch-panel@list', "#list-deactivate-{$pp->id}", 'Deactivate' );
            $browser->waitForText( 'To make a patch panel inactive, all ports must be available for use.' );
            $this->assertTrue( (bool) $pp->refresh()->active );

            // cease the port, which leaves it with a history
            $port->archive();
            $port->reset();

            $this->changeActiveStatus( $browser, 'patch-panel@list', "#list-deactivate-{$pp->id}", 'Deactivate' );
            $browser->waitForText( 'The patch panel has been marked as inactive' );
            $this->assertFalse( (bool) $pp->refresh()->active );

            $this->changeActiveStatus( $browser, 'patch-panel@list-inactive', "#list-reactivate-{$pp->id}", 'Reactivate' );
            $browser->waitForText( 'The patch panel has been marked as active' );
            $this->assertTrue( (bool) $pp->refresh()->active );

            // only inactive patch panels can be expunged
            $browser->visit( route( 'patch-panel@expunge', $pp ) )
                ->assertSee( "{$pp->name} is active and cannot be expunged." );
            $pp->update( [ 'active' => false ] );

            $browser->visit( route( 'patch-panel@list-inactive' ) )
                ->waitFor( '#patch-panel-list' );
            $this->openActionMenu( $browser );
            $browser->click( "#list-expunge-{$pp->id}" )
                ->waitForText( 'The patch panel you are going to delete has:' )
                ->assertSee( '6 ports.' )
                ->assertSee( '1 historical records.' )
                ->press( 'Expunge' )
                ->waitForText( 'The patch panel has been expunged.' );

            $this->assertModelMissing( $pp );
            $this->assertDatabaseEmpty( PatchPanelPort::class );
            $this->assertDatabaseEmpty( PatchPanelPortHistory::class );
        } );
    }

    /**
     * Open the Action menu of the only patch panel in the list
     */
    private function openActionMenu( Browser $browser ): void
    {
        $browser->click( '#patch-panel-list tbody .dropdown-toggle' )
            ->waitFor( '#patch-panel-list .dropdown-menu.show' );
    }

    /**
     * Choose Action > Change unused ports > $submenu > $action in the list of patch panels
     */
    private function chooseUnusedPortsAction( Browser $browser, string $submenu, string $action ): void
    {
        $browser->visit( route( 'patch-panel@list' ) )
            ->waitFor( '#patch-panel-list' );
        $this->openActionMenu( $browser );

        $browser->clickAtXPath( "//a[normalize-space()='Change unused ports']" )
            ->clickAtXPath( "//a[normalize-space()='{$submenu}']" )
            ->clickAtXPath( "//a[normalize-space()='{$submenu}']/following-sibling::ul/a[normalize-space()='{$action}']" );
    }

    private function changeActiveStatus( Browser $browser, string $listRoute, string $menuItem, string $button ): void
    {
        $browser->visit( route( $listRoute ) )
            ->waitFor( '#patch-panel-list' );
        $this->openActionMenu( $browser );

        $browser->click( $menuItem );
        $this->waitForDialog( $browser );
        $browser->press( $button );
    }

    /**
     * The racks to choose from are put into the page's script, and depend on the chosen location.
     */
    public function testFilterByRackWithSpecialCharacters(): void
    {
        $cabinet = Cabinet::findOrFail( 1 );
        $cabinet->forceFill( [ 'name' => 'O\'Brien "A" & <b>B</b>' ] )->save();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $cabinet ): void {
            $browser->visit( '/admin/patch-panel/list' )
                ->click( '#btn-filter-options' )
                ->waitFor( '#adv-search-select-locations' )
                ->select( 'location', (string)$cabinet->locationid );
            $this->assertSame( $cabinet->name, trim( $browser->script( "return document.querySelector( '#adv-search-select-cabinets option[value=\"1\"]' ).textContent;" )[ 0 ] ) );
        } );
    }

    /**
     * The same menu is on the page to edit a patch panel.
     */
    public function testChangeUnusedPortsWhenEditing(): void
    {
        $pp = $this->createPatchPanel( 4 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp ): void {
            $browser->visit( route( 'patch-panel@edit', [ 'pp' => $pp->id ] ) )
                ->click( '.extra-action.dropdown-toggle' )
                ->clickAtXPath( "//a[normalize-space()='Change unused ports']" )
                ->clickAtXPath( "//a[normalize-space()='Set duplex']" )
                ->clickAtXPath( "//a[normalize-space()='Set duplex']/following-sibling::ul/a[normalize-space()='Duplex']" )
                ->waitForText( '2 unused port pair(s) set as duplex.' );
            $this->assertSame( 2, $pp->patchPanelPorts()->whereNotNull( 'duplex_master_id' )->count() );
        } );
    }
}

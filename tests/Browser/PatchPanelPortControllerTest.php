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

use Illuminate\Support\Facades\Storage;
use IXP\Models\PatchPanelPort;
use IXP\Models\PatchPanelPortFile;
use IXP\Models\PatchPanelPortHistory;
use IXP\Models\PhysicalInterface;
use Laravel\Dusk\Browser;
use Override;
use Tests\DuskTestCase;
use Tests\Trait\CreatesPatchPanels;
use Tests\Trait\ModifiesEnv;

/**
 * Browser tests of everything that can be done to a patch panel port: its lifecycle from allocation to
 * cease, notes, files, emails, Letters of Agency, and the move / split / delete actions.
 *
 * The CI test data used: customer 5 (Imagine, with users imcustuser and imcustadmin) has physical
 * interface 7 on switch port 9 (switch1 GigabitEthernet9). Switch port 10 is not in use.
 */
class PatchPanelPortControllerTest extends DuskTestCase
{
    use CreatesPatchPanels;
    use ModifiesEnv;

    private const int CUSTOMER_ID              = 5;
    private const int SWITCH_ID                = 1;
    private const int CUSTOMER_SWITCH_PORT_ID  = 9;
    private const int UNUSED_SWITCH_PORT_ID    = 10;

    #[Override]
    protected function tearDown(): void
    {
        // files are uploaded to the application's real storage, not the test database
        foreach( PatchPanelPortFile::all() as $file ) {
            Storage::delete( 'files/' . $file->path() );
        }

        parent::tearDown();
    }

    /**
     * Allocate a port to a customer, connect it, request a cease and cease it.
     */
    public function testLifecycle(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $others = $this->otherPorts( $ppp );

            // 1. allocate: choosing the customer limits the switches and ports to theirs
            $this->visitPorts( $browser, $pp->id );
            $this->chooseAction( $browser, $ppp, 'Allocate' );
            $browser->waitForLocation( route( 'patch-panel-port@edit-allocate', $ppp ) )
                ->assertSelected( 'state', PatchPanelPort::STATE_AWAITING_XCONNECT )
                ->assertSelected( 'owned_by', PatchPanelPort::OWNED_CUST )
                ->select( 'customer_id', self::CUSTOMER_ID );
            $this->waitForOption( $browser, 'switch', self::SWITCH_ID );
            $browser->select( 'switch', self::SWITCH_ID );
            $this->waitForOption( $browser, 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID );

            $this->assertSame( [ '', (string) self::CUSTOMER_SWITCH_PORT_ID ], $this->optionValues( $browser, 'switch_port_id' ),
                "Only the customer's own port on this switch should be offered" );

            // choosing the switch port offers to change the status of its physical interface
            $browser->select( 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID )
                ->waitFor( '#pi_status_area' )
                ->waitUntil( "document.querySelector( '#pi_status' ).value === '" . PhysicalInterface::STATUS_CONNECTED . "'" )
                ->select( 'pi_status', PhysicalInterface::STATUS_XCONNECT )
                ->select( 'state', PatchPanelPort::STATE_AWAITING_XCONNECT )
                ->type( 'ticket_ref', 'TICKET-1' )
                ->press( 'Save Changes' )
                ->waitForLocation( route( 'patch-panel-port@list-for-patch-panel', $pp ) )
                ->waitFor( '#table-ppp' )
                ->assertSeeIn( '#table-ppp', 'Imagine' )
                ->assertSeeIn( '#table-ppp', 'switch1 :: GigabitEthernet9' )
                ->assertSeeIn( '#table-ppp', 'Awaiting Xconnect' );

            $ppp->refresh();
            $this->assertSame( PatchPanelPort::STATE_AWAITING_XCONNECT, $ppp->state );
            $this->assertSame( self::CUSTOMER_ID, $ppp->customer_id );
            $this->assertSame( self::CUSTOMER_SWITCH_PORT_ID, $ppp->switch_port_id );
            $this->assertSame( 'TICKET-1', $ppp->ticket_ref );
            $this->assertNotNull( $ppp->assigned_at );
            $this->assertSame( 25, strlen( $ppp->loa_code ) );
            $this->assertSame( PhysicalInterface::STATUS_XCONNECT, $this->physicalInterfaceStatus() );

            // 2. set connected: a missing colocation reference must be confirmed
            $this->chooseAction( $browser, $ppp, 'Set Connected' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->assertSee( 'Consider adding details' )->assertDontSee( 'cease request' );
            foreach( [ 1600, 500 ] as $width ) {
                $browser->resize( $width, 1200 )->pause( 400 );
                $this->assertSame( [], $browser->script( <<<'JS'
                    const body = document.querySelector( '#notes-modal-body' ).getBoundingClientRect();
                    return [ ...document.querySelectorAll( '#notes-modal-body input, #notes-modal-body .ts-wrapper, #notes-modal-body textarea' ) ]
                        .filter( field => field.getBoundingClientRect().right > body.right ).map( field => field.outerHTML );
                    JS )[ 0 ], "Fields that do not fit in the dialog, with a width of {$width}" );
            }
            $browser->resize( 1600, 1200 )->pause( 400 );
            $browser->select( '#notes-modal-body-pi-status', PhysicalInterface::STATUS_CONNECTED )
                ->press( '#notes-modal-btn-confirm' );
            $this->waitForDialog( $browser );
            $browser->assertSee( 'You have not entered a colocation reference.' )
                ->click( self::DIALOG_CANCEL )
                ->waitUntilMissing( self::DIALOG )
                ->type( '#notes-modal-body-colo-ref', 'XC-1234 & "B"' )
                ->press( '#notes-modal-btn-confirm' )
                ->waitForText( 'The patch panel port has been set to: Connected' )
                ->assertSeeIn( '#table-ppp', 'XC-1234 & "B"' );

            $ppp->refresh();
            $this->assertSame( PatchPanelPort::STATE_CONNECTED, $ppp->state );
            $this->assertSame( 'XC-1234 & "B"', $ppp->colo_circuit_ref );
            $this->assertNotNull( $ppp->connected_at );
            $this->assertSame( PhysicalInterface::STATUS_CONNECTED, $this->physicalInterfaceStatus() );

            // 3. request a cease
            $this->chooseAction( $browser, $ppp, 'Set Awaiting Cease' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->press( '#notes-modal-btn-confirm' )
                ->waitForText( 'The patch panel port has been set to: Awaiting Cease' );

            $ppp->refresh();
            $this->assertSame( PatchPanelPort::STATE_AWAITING_CEASE, $ppp->state );
            $this->assertNotNull( $ppp->cease_requested_at );

            // 4. cease: the port is archived as history, and becomes available again
            $this->chooseAction( $browser, $ppp, 'Set Ceased' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->press( '#notes-modal-btn-confirm' )
                ->waitForText( 'The patch panel port has been set to available again.' )
                ->assertSee( 'It was connected to switch1 :: GigabitEthernet9' )
                ->assertDontSeeIn( '#table-ppp', 'Imagine' );

            $ppp->refresh();
            $this->assertSame( PatchPanelPort::STATE_AVAILABLE, $ppp->state );
            $this->assertNull( $ppp->customer_id );
            $this->assertNull( $ppp->switch_port_id );

            $history = PatchPanelPortHistory::wherePatchPanelPortId( $ppp->id )->sole();
            $this->assertSame( self::CUSTOMER_ID, $history->cust_id );
            $this->assertSame( 'XC-1234 & "B"', $history->colo_circuit_ref );

            $this->assertSame( $others, $this->otherPorts( $ppp ), 'Other ports must not change' );

            // 5. the history has its own tab on the port's page
            $browser->visit( route( 'patch-panel-port@view', $ppp ) )
                ->assertVisible( "#ppp-{$ppp->id}" )
                ->clickLink( $history->ceased_at )
                ->waitForTextIn( "#ppp-history-{$history->id}", 'XC-1234' )
                ->assertMissing( "#ppp-{$ppp->id}" )
                // the link to a history record opens its tab
                ->visit( '/admin/dashboard' )
                ->visit( route( 'patch-panel-port@view', $ppp ) . "#ppp-history-{$history->id}" )
                ->waitForTextIn( "#ppp-history-{$history->id}", 'XC-1234' );
        } );
    }

    /**
     * Prewire a port to a switch port, undo it, and reserve and unreserve the port.
     */
    public function testPrewiredAndReserved(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $this->visitPorts( $browser, $pp->id );
            $this->chooseAction( $browser, $ppp, 'Set Prewired' );
            $browser->waitForLocation( route( 'patch-panel-port@edit-prewired', $ppp ) )
                ->assertMissing( '#customer_id' )
                ->select( 'switch', self::SWITCH_ID );
            $this->waitForOption( $browser, 'switch_port_id', self::UNUSED_SWITCH_PORT_ID );

            $this->assertNotContains( (string) self::CUSTOMER_SWITCH_PORT_ID, $this->optionValues( $browser, 'switch_port_id' ),
                'Switch ports in use should not be offered for prewiring' );

            $browser->select( 'switch_port_id', self::UNUSED_SWITCH_PORT_ID )
                ->press( 'Save Changes' )
                ->waitForLocation( route( 'patch-panel-port@list-for-patch-panel', $pp ) )
                ->waitFor( '#table-ppp' )
                ->assertSeeIn( '#table-ppp', 'Prewired' )
                ->assertSeeIn( '#table-ppp', 'switch1 :: GigabitEthernet10' );

            $ppp->refresh();
            $this->assertSame( PatchPanelPort::STATE_PREWIRED, $ppp->state );
            $this->assertSame( self::UNUSED_SWITCH_PORT_ID, $ppp->switch_port_id );

            foreach( [
                'Unset Prewired'   => PatchPanelPort::STATE_AVAILABLE,
                'Mark as Reserved' => PatchPanelPort::STATE_RESERVED,
                'Unreserve'        => PatchPanelPort::STATE_AVAILABLE,
            ] as $action => $state ) {
                $this->chooseAction( $browser, $ppp, $action );
                $browser->waitForText( 'The patch panel port has been set to: ' . PatchPanelPort::$STATES[ $state ] )
                    ->waitFor( '#table-ppp' );
                $this->assertSame( $state, $ppp->refresh()->state, "State after '{$action}'" );
            }
        } );
    }

    /**
     * The port's own page has the same actions as the list of ports.
     */
    public function testChangeStateOnPortPage(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );
        $ppp->update( [ 'state' => PatchPanelPort::STATE_OTHER ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $ppp ): void {
            $others = $this->otherPorts( $ppp );
            $browser->visit( route( 'patch-panel-port@view', $ppp ) );

            $choose = fn( string $action ): Browser => $browser->click( '#dropdownMenu1' )
                ->waitFor( '.dropdown-menu.show' )
                ->clickAtXPath( "//button[@id='dropdownMenu1']/following-sibling::div/a[normalize-space()='{$action}']" );

            foreach( [
                'Set Available'    => PatchPanelPort::STATE_AVAILABLE,
                'Mark as Reserved' => PatchPanelPort::STATE_RESERVED,
                'Unreserve'        => PatchPanelPort::STATE_AVAILABLE,
            ] as $action => $state ) {
                $choose( $action );
                $browser->waitForText( 'The patch panel port has been set to: ' . PatchPanelPort::$STATES[ $state ] )
                    ->assertRouteIs( 'patch-panel-port@view', $ppp );
                $this->assertSame( $state, $ppp->refresh()->state, "State after '{$action}'" );
            }

            // connect a port which already has a colocation reference: it is shown, and kept
            $this->allocate( $ppp, [ 'state' => PatchPanelPort::STATE_AWAITING_XCONNECT, 'colo_circuit_ref' => 'XC-9 & <2>' ] );
            $browser->refresh();
            $choose( 'Set Connected' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->assertInputValue( '#notes-modal-body-colo-ref', 'XC-9 & <2>' )
                ->press( '#notes-modal-btn-confirm' )
                ->waitForText( 'The patch panel port has been set to: Connected' );
            $this->assertSame( PatchPanelPort::STATE_CONNECTED, $ppp->refresh()->state );
            $this->assertSame( 'XC-9 & <2>', $ppp->colo_circuit_ref );

            $this->assertSame( $others, $this->otherPorts( $ppp ), 'Other ports must not change' );
        } );
    }

    /**
     * Every field of the edit form is saved as entered, shown again as saved, and can be cleared.
     */
    public function testEdit(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $others = $this->otherPorts( $ppp );

            $texts = [
                'description'      => 'A *short* description & "more" <2>',
                'colo_circuit_ref' => 'XC-1 "A"',
                'colo_billing_ref' => 'BILL-1 & <2>',
                'ticket_ref'       => "TICKET-1, O'Brien",
            ];
            $dates = [
                'assigned_at'        => '2026-01-02',
                'connected_at'       => '2026-02-03',
                'cease_requested_at' => '2026-03-04',
                'ceased_at'          => '2026-04-05',
            ];
            $selects = [
                'state'      => PatchPanelPort::STATE_AWAITING_CEASE,
                'chargeable' => PatchPanelPort::CHARGEABLE_HALF,
                'owned_by'   => PatchPanelPort::OWNED_IXP,
            ];

            // 1. fill in every field
            $browser->visit( route( 'patch-panel-port@edit', $ppp ) )
                ->assertInputValue( 'number', 'F1' )
                ->assertInputValue( 'patch_panel', $pp->name )
                ->select( 'customer_id', self::CUSTOMER_ID );
            $this->waitForOption( $browser, 'switch', self::SWITCH_ID );
            $browser->select( 'switch', self::SWITCH_ID );
            $this->waitForOption( $browser, 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID );
            $browser->select( 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID );
            $this->waitForOption( $browser, 'customer_id', self::CUSTOMER_ID );

            foreach( $texts as $field => $value ) {
                $browser->type( $field, $value );
            }
            foreach( $dates as $field => $value ) {
                $browser->value( "#{$field}", $value );
            }
            foreach( $selects as $field => $value ) {
                $browser->select( $field, $value );
            }
            $browser->radio( 'internal_use', '1' )
                ->click( '#notes' )
                ->append( '#notes', 'Public details & <more>' )
                ->click( '#private_notes' )
                ->append( '#private_notes', 'Private details & <more>' );
            $this->saveEditForm( $browser, $pp->id );

            // 2. all of it is in the database, and nothing else has changed
            $saved = $ppp->refresh()->getAttributes();
            foreach( $texts + $dates + $selects as $field => $value ) {
                $this->assertEquals( $value, $saved[ $field ], "Saved value of {$field}" );
            }
            $this->assertSame( self::CUSTOMER_ID, $ppp->customer_id );
            $this->assertSame( self::CUSTOMER_SWITCH_PORT_ID, $ppp->switch_port_id );
            $this->assertEquals( 1, $saved[ 'internal_use' ] );
            $heading = '### ' . now()->format( 'Y-m-d' ) . ' - travis';
            foreach( [ 'notes' => 'Public details & <more>', 'private_notes' => 'Private details & <more>' ] as $field => $value ) {
                $this->assertStringStartsWith( $heading, $saved[ $field ] );
                $this->assertStringEndsWith( $value, trim( $saved[ $field ] ) );
            }
            $this->assertNull( $saved[ 'duplex_master_id' ] );
            $this->assertSame( $others, $this->otherPorts( $ppp ), 'Other ports must not change' );

            // 3. the form shows what was saved
            $browser->visit( route( 'patch-panel-port@edit', $ppp ) )
                ->assertSelected( 'customer_id', self::CUSTOMER_ID )
                ->assertSelected( 'switch', self::SWITCH_ID )
                ->assertSelected( 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID )
                ->assertRadioSelected( 'internal_use', '1' );
            foreach( $texts + $dates as $field => $value ) {
                $browser->assertInputValue( $field, $value );
            }
            foreach( $selects as $field => $value ) {
                $browser->assertSelected( $field, $value );
            }

            // 4. saving it without changes changes nothing
            $this->saveEditForm( $browser, $pp->id );
            $this->assertSame( $this->withoutTimestamps( $saved ), $this->withoutTimestamps( $ppp->refresh()->getAttributes() ) );

            // 5. fields can be changed and cleared
            $browser->visit( route( 'patch-panel-port@edit', $ppp ) );
            foreach( array_keys( $texts ) as $field ) {
                $browser->clear( $field );
            }
            foreach( array_keys( $dates ) as $field ) {
                $browser->value( "#{$field}", '' );
            }
            $browser->press( '#reset-switch' )
                ->press( '#resetCustomer' )
                ->select( 'state', PatchPanelPort::STATE_BROKEN )
                ->select( 'chargeable', PatchPanelPort::CHARGEABLE_NO )
                ->select( 'owned_by', PatchPanelPort::OWNED_CUST )
                ->radio( 'internal_use', '0' );
            $this->saveEditForm( $browser, $pp->id );

            $ppp->refresh();
            foreach( array_keys( $texts + $dates ) as $field ) {
                $this->assertEmpty( $ppp->getAttributes()[ $field ], "{$field} should be cleared" );
            }
            $this->assertNull( $ppp->customer_id );
            $this->assertNull( $ppp->switch_port_id );
            $this->assertSame( PatchPanelPort::STATE_BROKEN, $ppp->state );
            $this->assertSame( PatchPanelPort::CHARGEABLE_NO, $ppp->chargeable );
            $this->assertSame( PatchPanelPort::OWNED_CUST, $ppp->owned_by );
            $this->assertEquals( 0, $ppp->getAttributes()[ 'internal_use' ] );
            $this->assertSame( $others, $this->otherPorts( $ppp ), 'Other ports must not change' );
        } );
    }

    /**
     * Saving a new port without changes does not record an owner, state or anything else that was not chosen.
     */
    public function testEditNewPortWithoutChanges(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $before = $ppp->getAttributes();

            $browser->visit( route( 'patch-panel-port@edit', $ppp ) );
            $this->assertSame( [ '', '', '', '' ], array_map( fn( string $id ): string => (string)$browser->value( $id ),
                [ '#owned_by', '#switch', '#switch_port_id', '#customer_id' ] ) );
            $this->saveEditForm( $browser, $pp->id );

            // empty text is stored as '' or null, which mean the same
            $normalise = fn( array $row ): array => array_map( fn( mixed $v ): mixed => $v ?? '', $this->withoutTimestamps( $row ) );
            $this->assertSame( $normalise( $before ), $normalise( $ppp->refresh()->getAttributes() ) );
        } );
    }

    /**
     * A form that is refused shows why, and saves nothing.
     */
    public function testEditValidation(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $ppp ): void {
            $before = $ppp->refresh()->getAttributes();

            $browser->visit( route( 'patch-panel-port@edit', $ppp ) )
                ->type( 'description', 'Not to be saved' )
                ->select( 'customer_id', self::CUSTOMER_ID );
            $this->waitForOption( $browser, 'switch', self::SWITCH_ID );
            $browser->select( 'switch', self::SWITCH_ID );
            $this->waitForOption( $browser, 'switch_port_id', self::CUSTOMER_SWITCH_PORT_ID );
            $browser->press( 'Save Changes' )
                ->waitForText( 'You need to select a switch port when a switch is selected' )
                ->assertInputValue( 'description', 'Not to be saved' );

            $this->assertSame( $before, $ppp->refresh()->getAttributes() );

            // shortcuts on the form
            $browser->click( '[data-ixp-fill="#connected_at"]' )
                ->assertInputValue( 'connected_at', now()->format( 'Y-m-d' ) )
                ->select( 'switch', self::SWITCH_ID )
                ->press( '#reset-switch' );
            $this->assertSame( '', $browser->value( '#switch' ) );
        } );
    }

    /**
     * Add public and private notes from the list of ports, and preview them.
     */
    public function testNotes(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );
        $this->allocate( $ppp );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $this->visitPorts( $browser, $pp->id );
            $this->chooseAction( $browser, $ppp, 'Notes...' );
            $this->waitForModal( $browser, '#notes-modal' );

            // a heading with the date and user is added when the notes are clicked, and removed if nothing is typed
            $heading = '### ' . now()->format( 'Y-m-d' ) . ' - travis';
            $browser->click( '#notes-modal-body-public-notes' );
            $this->assertStringStartsWith( $heading, $browser->value( '#notes-modal-body-public-notes' ) );
            $browser->click( '#notes-modal-label' );
            $this->assertSame( '', $browser->value( '#notes-modal-body-public-notes' ) );

            $browser->click( '#notes-modal-body-public-notes' )
                ->append( '#notes-modal-body-public-notes', 'A **public** note & <more>' )
                ->click( '#public-note-tab a[href="#preview1"]' )
                ->waitForTextIn( '#preview1 strong', 'public' )
                ->click( '#notes-modal a[href="#private-note-tab"]' )
                ->waitFor( '#notes-modal-body-private-notes' )
                ->click( '#notes-modal-body-private-notes' )
                ->append( '#notes-modal-body-private-notes', 'A private note' )
                ->press( '#notes-modal-btn-confirm' )
                ->waitUntilMissing( '#notes-modal' )
                ->waitForTextIn( '#table-ppp', 'N+' )
                ->assertSeeIn( '#table-ppp', 'N-' );

            $ppp->refresh();
            $this->assertStringStartsWith( $heading, $ppp->notes );
            $this->assertStringContainsString( 'A **public** note & <more>', $ppp->notes );
            $this->assertStringContainsString( 'A private note', $ppp->private_notes );

            $browser->visit( route( 'patch-panel-port@view', $ppp ) )
                ->assertSeeIn( 'strong', 'public' )
                ->assertSee( 'A private note' );
        } );
    }

    /**
     * Attach files to a port, change who can see them and delete them, from the list and from the port's page.
     */
    public function testFiles(): void
    {
        $pp   = $this->createPatchPanel();
        $ppp  = $this->port( $pp, 1 );
        $this->allocate( $ppp );

        $path = sys_get_temp_dir() . '/dusk-' . uniqid() . '.txt';
        $name = basename( $path );
        file_put_contents( $path, 'A test file' );

        try {
            $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp, $path, $name ): void {
                $upload = function() use ( $browser, $pp, $ppp, $path ): void {
                    $this->visitPorts( $browser, $pp->id );
                    $this->chooseAction( $browser, $ppp, 'Attach file...' );
                    $this->waitForDialog( $browser );
                    $browser->attach( '#upload input[type="file"]', $path );
                };

                // 1. upload, which is private, make public and delete again in the upload dialog
                $upload();
                $browser->waitForTextIn( '#upload-ul', 'File uploaded.' )
                    ->assertSeeIn( '#upload-ul', $name );

                $file = PatchPanelPortFile::sole();
                $this->assertSame( $ppp->id, $file->patch_panel_port_id );
                $this->assertSame( $name, $file->name );
                $this->assertTrue( (bool) $file->is_private );
                $this->assertSame( 'A test file', Storage::get( 'files/' . $file->path() ) );

                $browser->assertPresent( "#uploaded-file-toggle-private-{$file->id}.fa-lock" )
                    ->click( "#uploaded-file-toggle-private-{$file->id}" )
                    ->waitFor( "#uploaded-file-toggle-private-{$file->id}.fa-unlock" );
                $this->assertFalse( (bool) $file->refresh()->is_private );

                $browser->click( "#uploaded-file-delete-{$file->id}" )
                    ->waitUntilMissing( "#uploaded-file-{$file->id}" );
                $this->assertModelMissing( $file );
                $this->assertFalse( Storage::exists( 'files/' . $file->path() ) );

                // 2. a file with the same name is refused
                $upload();
                $browser->waitForTextIn( '#upload-ul', 'File uploaded.' );
                $upload();
                $browser->waitForTextIn( '#upload-ul', 'This port already has a file with the same name.' );
                $file = PatchPanelPortFile::sole();

                // 3. the same actions on the port's page
                $browser->visit( route( 'patch-panel-port@view', $ppp ) )
                    ->assertSee( $name );
                $heights = $browser->script( "return [ ...document.querySelectorAll( '#file_row_{$file->id} td' ) ].map( cell => cell.offsetHeight );" )[ 0 ];
                $this->assertCount( 1, array_unique( $heights ), 'The cells of a file are as high as its row' );
                $browser->assertPresent( "#file-private-state-{$file->id}.fa-lock" )
                    ->click( ".file-toggle-private[data-object-id='{$file->id}']" )
                    ->waitFor( "#file-private-state-{$file->id}.fa-unlock" );
                $this->assertFalse( (bool) $file->refresh()->is_private );

                $browser->click( "[data-ixp-confirm][href$='/file/delete/{$file->id}']" );
                $this->waitForDialog( $browser );
                $browser->assertSee( 'Do you really want to delete this file?' )
                    ->press( 'Delete' )
                    ->waitForText( 'Patch Panel Port File deleted.' );
                $this->assertModelMissing( $file );
            } );
        } finally {
            unlink( $path );
        }
    }

    /**
     * Send each type of email about a port.
     */
    public function testEmails(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );
        $this->allocate( $ppp, [ 'colo_circuit_ref' => 'XC "1" & <2>' ] );

        // write emails to the log, so that what was sent can be compared with what was entered
        $this->overrideEnv( [ 'MAIL_MAILER' => 'log' ] );
        $this->awaitArtisanEnvReload();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            // email => is the LoA ticked by default? (the LoA email always has it, so has no checkbox), and tick it?
            foreach( [
                [ 'Email - Connect',     true,  true ],
                [ 'Email - Connect',     true,  false ],
                [ 'Email - Cease',       false, false ],
                [ 'Email - Information', false, true ],
                [ 'Email - LoA',         null,  true ],
            ] as [ $action, $default, $attachLoa ] ) {
                $this->visitPorts( $browser, $pp->id );
                $this->chooseAction( $browser, $ppp, $action );

                $browser->waitFor( '#email_text' );
                $this->assertNotSame( '', trim( $browser->value( '#email_subject' ) ), "{$action}: subject" );
                $this->assertStringContainsString( $ppp->name(), $browser->value( '#email_text' ), "{$action}: body" );
                $this->assertStringContainsString( 'XC "1" & <2>', $browser->value( '#email_text' ), "{$action}: special characters" );

                if( $default === null ) {
                    $browser->assertMissing( 'input[name="loa"]' );
                } else {
                    $default ? $browser->assertChecked( 'loa' ) : $browser->assertNotChecked( 'loa' );
                    $attachLoa ? $browser->check( 'loa' ) : $browser->uncheck( 'loa' );
                }

                $logSize = $this->logSize();

                $browser->type( 'email_to', 'noc@example.com' )
                    ->type( 'email_cc', 'cc@example.com' )
                    ->type( 'email_bcc', 'bcc@example.com' )
                    ->type( 'email_subject', "Subject for {$action}" )
                    ->append( 'email_text', "\n\nAdded by the test" )
                    ->click( 'a[href="#preview"]' )
                    ->waitForTextIn( '#preview', $ppp->name() )
                    ->press( 'Send Email' )
                    ->waitForLocation( route( 'patch-panel-port@list-for-patch-panel', $pp ) )
                    ->assertSee( 'Email sent.' );

                $email = (string) file_get_contents( storage_path( 'logs/laravel.log' ), offset: $logSize );
                $this->assertStringContainsString( 'To: noc@example.com', $email );
                $this->assertStringContainsString( 'Cc: cc@example.com', $email );
                $this->assertStringContainsString( "Subject: Subject for {$action}", $email );
                $this->assertStringContainsString( 'Added by the test', $email );
                $this->assertSame( $attachLoa, str_contains( $email, 'application/pdf' ), "{$action}: LoA attached" );
            }

            // an invalid address is refused, and what was typed is kept
            $browser->visit( route( 'patch-panel-port-email@form', [ 'ppp' => $ppp, 'type' => PatchPanelPort::EMAIL_INFO ] ) )
                ->type( 'email_to', 'not-an-email-address' )
                ->type( 'email_subject', 'A changed subject' )
                ->press( 'Send Email' )
                ->waitForText( 'No valid recipients' )
                ->assertInputValue( 'email_subject', 'A changed subject' );
        } );
    }

    /**
     * The Letter of Agency is a PDF, which a colocation provider can verify without logging in.
     */
    public function testLetterOfAgency(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );
        $this->allocate( $ppp );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $ppp ): void {
            // headless Chrome cannot show a PDF, so request it from the page
            $browser->visit( route( 'patch-panel-port@view', $ppp ) );
            $browser->driver->manage()->timeouts()->setScriptTimeout( 20 );
            [ $status, $type, $start ] = $browser->driver->executeAsyncScript(
                'const done = arguments[ 1 ]; fetch( arguments[ 0 ] ).then( async r => done( [ r.status, r.headers.get( "content-type" ), ( await r.text() ).substring( 0, 5 ) ] ) );',
                [ route( 'patch-panel-port-loa@view', $ppp ) ]
            );
            $this->assertSame( [ 200, 'application/pdf', '%PDF-' ], [ $status, $type, $start ] );

            $browser->visit( '/logout' )
                ->visit( route( 'patch-panel-port-loa@verify', [ 'ppp' => $ppp, 'code' => $ppp->loa_code ] ) )
                ->assertSee( 'Verification Succeeded!' )
                ->assertSee( $ppp->circuitReference() )
                ->assertSee( 'COLO-PP-1' )
                ->visit( route( 'patch-panel-port-loa@verify', [ 'ppp' => $ppp, 'code' => 'WRONGCODE' ] ) )
                ->assertSee( 'Verification Failed!' )
                ->assertDontSee( 'COLO-PP-1' );
        } );
    }

    /**
     * Move a port to another position.
     */
    public function testMove(): void
    {
        $pp   = $this->createPatchPanel();
        $from = $this->port( $pp, 1 );
        $to   = $this->port( $pp, 4 );
        $this->allocate( $from );
        $this->allocate( $this->port( $pp, 2 ), [ 'switch_port_id' => null ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $from, $to ): void {
            $this->visitPorts( $browser, $pp->id );
            $this->chooseAdminAction( $browser, $from, 'Move Port' );
            $browser->waitForLocation( route( 'patch-panel-port@move-form', $from ) )
                ->select( 'patch_panel_id', $pp->id );
            $this->waitForOption( $browser, 'port_id', $to->id );

            $this->assertNotContains( (string) $this->port( $pp, 2 )->id, $this->optionValues( $browser, 'port_id' ),
                'Ports in use should not be offered' );

            $browser->select( 'port_id', $to->id )
                ->press( 'Save Changes' )
                ->waitForText( 'Patch panel port moved.' );

            $this->assertNull( $from->refresh()->customer_id );
            $this->assertSame( PatchPanelPort::STATE_AVAILABLE, $from->state );
            $this->assertSame( self::CUSTOMER_ID, $to->refresh()->customer_id );
            $this->assertSame( self::CUSTOMER_SWITCH_PORT_ID, $to->switch_port_id );
            $this->assertSame( PatchPanelPort::STATE_CONNECTED, $to->state );
            $this->assertStringContainsString( 'Moved from PP Test 1/F1 by travis', $to->private_notes );
        } );
    }

    /**
     * Make a port duplex, move it with its partner, and split it.
     */
    public function testDuplex(): void
    {
        $pp = $this->createPatchPanel();
        [ $p1, $p2, $p3, $p4 ] = array_map( fn( int $n ): PatchPanelPort => $this->port( $pp, $n ), [ 1, 2, 3, 4 ] );
        $this->allocate( $p1 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $p1, $p2, $p3, $p4 ): void {
            // 1. ticking duplex suggests the next port as the partner
            $browser->visit( route( 'patch-panel-port@edit', $p1 ) )
                ->assertMissing( '#duplex-port-area' )
                ->check( 'duplex' )
                ->waitFor( '#duplex-port-area' )
                ->assertSelected( 'partner_port', $p2->id )
                ->press( 'Save Changes' )
                ->waitForLocation( route( 'patch-panel-port@list-for-patch-panel', $pp ) )
                ->waitForTextIn( '#table-ppp', 'F1/F2 (1)' );
            $this->assertSame( $p1->id, $p2->refresh()->duplex_master_id );

            // the form shows the port as duplex, and saving it without changes changes nothing
            $rows = fn(): array => $pp->patchPanelPorts()->orderBy( 'id' )->get()
                ->map( fn( PatchPanelPort $ppp ): array => $this->withoutTimestamps( $ppp->getAttributes() ) )->all();
            $duplex = $rows();
            $browser->visit( route( 'patch-panel-port@edit', $p1 ) )
                ->waitFor( '#duplex-port-area' )
                ->assertChecked( 'duplex' )
                ->assertSelected( 'partner_port', $p2->id );
            $this->saveEditForm( $browser, $pp->id );
            $this->assertSame( $duplex, $rows() );

            // unticking duplex releases the partner port only
            $browser->visit( route( 'patch-panel-port@edit', $p1 ) )
                ->waitFor( '#duplex-port-area' )
                ->uncheck( 'duplex' )
                ->waitUntilMissing( '#duplex-port-area' );
            $this->saveEditForm( $browser, $pp->id );
            $this->assertNull( $p2->refresh()->duplex_master_id );
            $this->assertSame( PatchPanelPort::STATE_AVAILABLE, $p2->state );
            $this->assertSame( $duplex[ 0 ], $rows()[ 0 ] );

            // and ticking it again pairs them again
            $browser->visit( route( 'patch-panel-port@edit', $p1 ) )
                ->assertNotChecked( 'duplex' )
                ->check( 'duplex' )
                ->waitFor( '#duplex-port-area' );
            $this->saveEditForm( $browser, $pp->id );
            $this->assertSame( $p1->id, $p2->refresh()->duplex_master_id );
            $browser->waitForTextIn( '#table-ppp', 'F1/F2 (1)' );

            // 2. moving it needs a new partner port too, and again suggests the next one
            $this->chooseAdminAction( $browser, $p1, 'Move Port' );
            $browser->waitForLocation( route( 'patch-panel-port@move-form', $p1 ) )
                ->select( 'patch_panel_id', $pp->id );
            $this->waitForOption( $browser, 'port_id', $p3->id );
            $browser->select( 'port_id', $p3->id )
                ->waitFor( '#area_slave' )
                ->assertSelected( 'slave_id', $p4->id )
                ->press( 'Save Changes' )
                ->waitForText( 'Patch panel port moved.' )
                ->waitForTextIn( '#table-ppp', 'F3/F4 (2)' );
            $this->assertSame( self::CUSTOMER_ID, $p3->refresh()->customer_id );
            $this->assertSame( $p3->id, $p4->refresh()->duplex_master_id );
            $this->assertNull( $p2->refresh()->duplex_master_id );

            // 3. split it: the customer keeps the first port
            $this->chooseAdminAction( $browser, $p3, 'Split Port' );
            $this->waitForDialog( $browser );
            $browser->assertSee( 'The slave port (F4) will be removed from the master port (F3)' )
                ->press( 'Split' )
                ->waitForText( 'Patch Panel port splited.' );
            $this->assertNull( $p4->refresh()->duplex_master_id );
            $this->assertSame( PatchPanelPort::STATE_AVAILABLE, $p4->state );
            $this->assertSame( self::CUSTOMER_ID, $p3->refresh()->customer_id );
        } );
    }

    /**
     * Delete a port.
     */
    public function testDelete(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 6 );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $this->visitPorts( $browser, $pp->id );

            // closing the dialog changes nothing
            $this->chooseAdminAction( $browser, $ppp, 'Delete Port' );
            $this->waitForDialog( $browser );
            $browser->assertSee( 'Do you really want to delete this port?' )
                ->click( self::DIALOG . ' .modal-footer .btn-secondary' )
                ->waitUntilMissing( self::DIALOG );
            $this->assertModelExists( $ppp );

            $browser->refresh()->waitFor( '#table-ppp' );
            $this->chooseAdminAction( $browser, $ppp, 'Delete Port' );
            $this->waitForDialog( $browser );
            $browser->click( self::DIALOG . ' .btn-danger' )
                ->waitForText( 'Patch Panel port deleted.' );
            $this->assertModelMissing( $ppp );
            $this->assertSame( 5, $pp->patchPanelPorts()->count() );
        } );
    }

    /**
     * A customer sees their own cross connect, without private notes, private files or any actions.
     */
    public function testViewAsCustomer(): void
    {
        $pp    = $this->createPatchPanel();
        $own   = $this->port( $pp, 1 );
        $other = $this->port( $pp, 2 );
        $this->allocate( $own, [ 'notes' => 'A public note', 'private_notes' => 'A private note' ] );
        $this->allocate( $other, [ 'customer_id' => 2, 'switch_port_id' => null ] );

        foreach( [ 'public.txt' => false, 'private.txt' => true ] as $name => $private ) {
            PatchPanelPortFile::create( [
                'patch_panel_port_id' => $own->id,
                'name'                => $name,
                'type'                => 'text/plain',
                'uploaded_at'         => now(),
                'uploaded_by'         => 'travis',
                'size'                => 10,
                'is_private'          => $private,
                'storage_location'    => hash( 'sha256', "dusk-{$name}" ),
            ] );
        }

        $this->browseAs( 'imcustuser', function( Browser $browser ) use ( $own, $other ): void {
            $browser->visit( route( 'patch-panel-port@view', $own ) )
                ->assertSee( $own->circuitReference() )
                ->assertSee( 'A public note' )
                ->assertDontSee( 'A private note' )
                ->assertSee( 'public.txt' )
                ->assertDontSee( 'private.txt' )
                ->assertDontSee( 'Change State' )
                ->assertMissing( "[data-ixp-confirm][href*='/file/delete/']" )
                ->visit( route( 'patch-panel-port@view', $other ) )
                ->assertSee( '404' )
                ->assertDontSee( $other->circuitReference() );
        }, [ '404 (Not Found)' ] );
    }

    /**
     * Connect a port to the customer, as if it had been allocated and set connected.
     *
     * @param array<string, mixed> $attributes
     */
    private function allocate( PatchPanelPort $ppp, array $attributes = [] ): void
    {
        $ppp->update( [
            'state'          => PatchPanelPort::STATE_CONNECTED,
            'customer_id'    => self::CUSTOMER_ID,
            'switch_port_id' => self::CUSTOMER_SWITCH_PORT_ID,
            'assigned_at'    => '2026-01-01',
            'connected_at'   => '2026-01-02',
            'loa_code'       => "LOACODE{$ppp->id}",
            ...$attributes,
        ] );
    }

    private function logSize(): int
    {
        clearstatcache();
        $log = storage_path( 'logs/laravel.log' );

        return is_file( $log ) ? (int) filesize( $log ) : 0;
    }

    private function physicalInterfaceStatus(): int
    {
        return PhysicalInterface::whereSwitchportid( self::CUSTOMER_SWITCH_PORT_ID )->sole()->status;
    }

    private function visitPorts( Browser $browser, int $patchPanelId ): void
    {
        $browser->visit( route( 'patch-panel-port@list-for-patch-panel', $patchPanelId ) )
            ->waitFor( '#table-ppp' );
    }

    private function saveEditForm( Browser $browser, int $patchPanelId ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForLocation( route( 'patch-panel-port@list-for-patch-panel', $patchPanelId ) )
            ->waitFor( '#table-ppp' );
    }

    /**
     * The database rows of every port but this one, to check that an action does not change them.
     *
     * @return list<array<string, mixed>>
     */
    private function otherPorts( PatchPanelPort $ppp ): array
    {
        return PatchPanelPort::whereKeyNot( $ppp->id )->orderBy( 'id' )->get()->map->getAttributes()->all();
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    private function withoutTimestamps( array $attributes ): array
    {
        return array_diff_key( $attributes, [ 'updated_at' => true ] );
    }

    /**
     * Choose an item from a port's Action menu in the list of ports.
     */
    private function chooseAction( Browser $browser, PatchPanelPort $ppp, string $action ): void
    {
        $menu = "//li[@id='danger-dropdown-{$ppp->id}']/ancestor::ul[1]";

        $browser->clickAtXPath( "{$menu}/preceding-sibling::button" )
            ->waitFor( '.dropdown-menu.show' )
            ->clickAtXPath( "{$menu}/a[normalize-space()='{$action}']" );
    }

    /**
     * Choose an item from the Admin Actions submenu of a port's Action menu.
     */
    private function chooseAdminAction( Browser $browser, PatchPanelPort $ppp, string $action ): void
    {
        $submenu = "#danger-dropdown-{$ppp->id}";

        $browser->clickAtXPath( "//li[@id='danger-dropdown-{$ppp->id}']/ancestor::ul[1]/preceding-sibling::button" )
            ->waitFor( '.dropdown-menu.show' )
            ->click( "{$submenu} a.submenu" )
            ->waitFor( "{$submenu} ul" )
            ->clickAtXPath( "//li[@id='danger-dropdown-{$ppp->id}']/ul/a[normalize-space()='{$action}']" );
    }

    /**
     * Wait for AJAX to add an option to a dropdown.
     */
    private function waitForOption( Browser $browser, string $select, int $value ): void
    {
        $browser->waitUntil( "document.querySelector( '#{$select} option[value=\"{$value}\"]' ) !== null" );
    }

    /**
     * @return list<string>
     */
    private function optionValues( Browser $browser, string $select ): array
    {
        return $browser->script( "return [ ...document.querySelectorAll( '#{$select} option' ) ].map( o => o.value );" )[ 0 ];
    }

    public function testUploadFails(): void
    {
        $pp  = $this->createPatchPanel();
        $ppp = $this->port( $pp, 1 );
        $this->allocate( $ppp );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $pp, $ppp ): void {
            $this->fakeResponses( $browser, [ 'patch-panel-port/file/upload' => null ] );

            $this->visitPorts( $browser, $pp->id );
            $this->chooseAction( $browser, $ppp, 'Attach file...' );
            $this->waitForDialog( $browser );
            $browser->attach( '#upload input[type="file"]', __FILE__ )
                ->waitForTextIn( '#upload-ul', 'Upload Error: Server Error (404)' )
                ->assertSeeIn( '#upload-ul', basename( __FILE__ ) );
            $this->assertSame( 0, PatchPanelPortFile::count() );

            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
        }, [ '/no-such-page' ] );
    }
}

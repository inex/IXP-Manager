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

namespace Tests\Http\Controllers\PatchPanel\Port;

use IXP\Models\PatchPanelPort;
use IXP\Models\PatchPanelPortFile;
use Tests\TestCase;
use Tests\Trait\CreatesPatchPanels;

class PortControllerTest extends TestCase
{
    use CreatesPatchPanels;

    /**
     * Changing the state of a port must need a POST request, which needs a CSRF token. Otherwise, a link or
     * redirect on any other website could change it when followed by a logged in superuser.
     */
    public function testChangeStatusIsRefusedForGetRequests(): void
    {
        $ppp    = $this->connectedPort();
        $before = $ppp->getAttributes();

        foreach( array_keys( PatchPanelPort::$STATES ) as $state ) {
            $this->actingAs( $this->getSuperUser() )
                ->get( route( 'patch-panel-port@change-status', [ 'ppp' => $ppp, 'status' => $state ] ) )
                ->assertMethodNotAllowed();
        }

        $this->assertSame( $before, $ppp->refresh()->getAttributes() );
        $this->assertSame( 0, $ppp->patchPanelPortHistories()->count() );
    }

    public function testChangeStatus(): void
    {
        $ppp = $this->connectedPort();

        $this->actingAs( $this->getSuperUser() )
            ->post( route( 'patch-panel-port@change-status', [ 'ppp' => $ppp, 'status' => PatchPanelPort::STATE_AWAITING_CEASE ] ) )
            ->assertRedirect();

        $this->assertSame( PatchPanelPort::STATE_AWAITING_CEASE, $ppp->refresh()->state );
        $this->assertSame( 5, $ppp->customer_id );
    }

    public function testChangeStatusNeedsSuperUser(): void
    {
        $ppp    = $this->connectedPort();
        $before = $ppp->getAttributes();
        $url    = route( 'patch-panel-port@change-status', [ 'ppp' => $ppp, 'status' => PatchPanelPort::STATE_CEASED ] );

        $this->post( $url )->assertRedirect( route( 'login@showForm' ) );
        $this->actingAs( $this->getCustUser() )->post( $url )->assertForbidden();
        $this->actingAs( $this->getCustAdminUser() )->post( $url )->assertForbidden();

        $this->assertSame( $before, $ppp->refresh()->getAttributes() );
    }

    /**
     * The colocation reference is plain text: it is saved as entered, and escaped when it is shown.
     */
    public function testSetNotesSavesColocationReferenceAsEntered(): void
    {
        $ppp       = $this->connectedPort();
        $reference = 'XC "1" & <script>alert(1)</script>';

        $this->actingAs( $this->getSuperUser() )
            ->post( route( 'patch-panel-port/set-notes', $ppp ), [ 'colo_circuit_ref' => $reference ] )
            ->assertJson( [ 'success' => true ] );

        $this->assertSame( $reference, $ppp->refresh()->colo_circuit_ref );

        foreach( [
            route( 'patch-panel-port@list-for-patch-panel', $ppp->patch_panel_id ),
            route( 'patch-panel-port@view', $ppp ),
            route( 'patch-panel-port@edit', $ppp ),
        ] as $url ) {
            $this->get( $url )->assertOk()
                ->assertDontSee( '<script>alert(1)</script>', false );
        }
    }

    /**
     * Notes and descriptions are Markdown. They are saved as entered, so HTML must be made safe wherever they
     * are shown: to superusers, to the customer, and in the forms and emails they are copied to.
     */
    public function testMarkdownIsSavedAsEnteredAndShownSafely(): void
    {
        $ppp    = $this->connectedPort();
        $unsafe = "> A & B's **\"note\"** <script>alert(1)</script> <img src=x onerror=alert(2)> [x](javascript:alert(3)) </textarea>";
        $fields = [ 'notes' => $unsafe, 'private_notes' => "SUPERUSERS ONLY {$unsafe}", 'description' => "Short {$unsafe}" ];

        $this->actingAs( $this->getSuperUser() )
            ->put( route( 'patch-panel-port@update', $ppp ), [
                ...$fields,
                'number'         => 'F1',
                'patch_panel'    => 'PP Test 1',
                'state'          => PatchPanelPort::STATE_CONNECTED,
                'customer_id'    => 5,
                'switch'         => 1,
                'switch_port_id' => 9,
                'chargeable'     => PatchPanelPort::CHARGEABLE_NO,
                'owned_by'       => PatchPanelPort::OWNED_CUST,
            ] )
            ->assertSessionHasNoErrors()
            ->assertRedirect( route( 'patch-panel-port@list-for-patch-panel', $ppp->patch_panel_id ) );
        $this->assertSame( $fields, $ppp->refresh()->only( array_keys( $fields ) ) );

        // saving from the notes dialog too
        $this->post( route( 'patch-panel-port/set-notes', $ppp ), [ 'notes' => $unsafe, 'private_notes' => "SUPERUSERS ONLY {$unsafe}" ] );
        $this->assertSame( $fields, $ppp->refresh()->only( array_keys( $fields ) ) );

        // a ceased port keeps them in its history, which is shown on the port's page
        $ppp->archive();

        $pages = [
            [ $this->getSuperUser(), route( 'patch-panel-port@list-for-patch-panel', $ppp->patch_panel_id ) ],
            [ $this->getSuperUser(), route( 'patch-panel-port@view', $ppp ) ],
            [ $this->getSuperUser(), route( 'patch-panel-port@edit', $ppp ) ],
            [ $this->getSuperUser(), route( 'patch-panel-port-email@form', [ 'ppp' => $ppp, 'type' => PatchPanelPort::EMAIL_INFO ] ) ],
            [ $this->getSuperUser(), route( 'patch-panel-port-email@form', [ 'ppp' => $ppp, 'type' => PatchPanelPort::EMAIL_CEASE ] ) ],
            [ $this->getSuperUser(), route( 'customer@overview', [ 'cust' => 5, 'tab' => 'cross-connects' ] ) ],
            [ $this->getCustUser(),  route( 'patch-panel-port@view', $ppp ) ],
        ];
        foreach( $pages as [ $user, $url ] ) {
            $html = (string) $this->actingAs( $user )->get( $url )->assertOk()->getContent();

            foreach( [ '<script>alert(1)', '<img src=x', 'href="javascript:', 'A & B\'s **"note"** </textarea>' ] as $dangerous ) {
                $this->assertStringNotContainsString( $dangerous, $html, "{$user->username}: {$url}" );
            }
        }

        // ... and the harmless part is still formatted
        $this->actingAs( $this->getCustUser() )->get( route( 'patch-panel-port@view', $ppp ) )
            ->assertSee( '<strong>"note"</strong>', false )
            ->assertDontSee( 'SUPERUSERS ONLY' );
    }

    /**
     * When a cross connect ceases, all of its files go to its history, and none stay for who gets the port next.
     */
    public function testFilesAreArchived(): void
    {
        $ppp = $this->connectedPort();
        $this->attachFiles( $ppp );

        foreach( [ PatchPanelPort::STATE_AWAITING_CEASE, PatchPanelPort::STATE_CEASED ] as $state ) {
            $this->actingAs( $this->getSuperUser() )->post( route( 'patch-panel-port@change-status', [ 'ppp' => $ppp, 'status' => $state ] ) );
        }

        $this->assertSame( PatchPanelPort::STATE_AVAILABLE, $ppp->refresh()->state );
        $this->assertSame( 0, $ppp->patchPanelPortFiles()->count() );
        $files = $ppp->patchPanelPortHistories()->sole()->patchPanelPortHistoryFiles;
        $this->assertEqualsCanonicalizing( [ [ 'private.txt', true ], [ 'public.txt', false ] ], $files->map( fn( $file ): array => [ $file->name, $file->is_private ] )->all() );

        // the customer cannot get the private one
        $this->actingAs( $this->getCustUser() )
            ->get( route( 'patch-panel-port-history-file@download', $files->firstWhere( 'is_private', true ) ) )->assertForbidden();
    }

    /**
     * Files move with a cross connect that is moved to another port, rather than to the history of the old one.
     */
    public function testFilesAreMoved(): void
    {
        $ppp  = $this->connectedPort();
        $dest = $this->port( $ppp->patchPanel, 2 );
        $this->attachFiles( $ppp );

        $this->assertTrue( $ppp->move( $dest ) );

        $this->assertEqualsCanonicalizing( [ 'private.txt', 'public.txt' ], $dest->patchPanelPortFiles()->pluck( 'name' )->all() );
        $this->assertSame( 0, $ppp->patchPanelPortFiles()->count() );
        $this->assertCount( 0, $ppp->patchPanelPortHistories()->sole()->patchPanelPortHistoryFiles );
    }

    private function attachFiles( PatchPanelPort $ppp ): void
    {
        foreach( [ 'private.txt' => true, 'public.txt' => false ] as $name => $isPrivate ) {
            PatchPanelPortFile::create( [
                'patch_panel_port_id' => $ppp->id, 'name' => $name, 'type' => 'text/plain', 'uploaded_at' => now(), 'uploaded_by' => 'travis',
                'size' => 1, 'is_private' => $isPrivate, 'storage_location' => hash( 'sha256', $name ),
            ] );
        }
    }

    private function connectedPort(): PatchPanelPort
    {
        $ppp = $this->port( $this->createPatchPanel(), 1 );
        $ppp->update( [
            'state'            => PatchPanelPort::STATE_CONNECTED,
            'customer_id'      => 5,
            'switch_port_id'   => 9,
            'colo_circuit_ref' => 'XC-1',
        ] );

        return $ppp->refresh();
    }
}

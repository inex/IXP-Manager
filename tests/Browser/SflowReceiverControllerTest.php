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

use IXP\Models\SflowReceiver;
use IXP\Models\VirtualInterface;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

class SflowReceiverControllerTest extends DuskTestCase
{
    use FillsForms;

    public function testAddEditAndDelete(): void
    {
        $this->overrideServerConfig( [ 'grapher.backends.sflow.enabled' => true ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $interfaces = $this->rows( VirtualInterface::class );
            $other      = SflowReceiver::create( [ 'virtual_interface_id' => 2, 'dst_ip' => '192.0.2.99', 'dst_port' => 99 ] );
            $before     = $this->rowWithoutTimestamp( $other->refresh() );
            $values     = [ 'dst_ip' => '192.0.2.10', 'dst_port' => '6343' ];

            $browser->visit( '/admin/interfaces/virtual/edit/1' )
                ->click( 'a.btn-sm[href$="/sflow-receiver/create/vintid/1"]' )
                ->waitForText( 'Create Sflow Receiver' );
            $this->fillForm( $browser, [ ...$values, 'dst_ip' => 'not-an-ip' ] );
            $browser->press( 'Create' )
                ->waitForText( 'The dst ip must be a valid IP address.' );
            $this->assertFormShows( $browser, [ ...$values, 'dst_ip' => 'not-an-ip' ] );

            $this->fillForm( $browser, $values );
            $browser->press( 'Create' )
                ->waitForText( 'Sflow receiver created.' )
                ->assertPathIs( '/admin/interfaces/virtual/edit/1' )
                ->assertSeeIn( '#table-sflr', '192.0.2.10' );
            $receiver = SflowReceiver::orderByDesc( 'id' )->firstOrFail();
            $this->assertRowMatches( [ 'virtual_interface_id' => '1', ...$values ], $receiver );

            // save changes, and then save it without changes
            foreach( [ $values, [ 'dst_ip' => '2001:db8::10', 'dst_port' => '65535' ] ] as $expected ) {
                foreach( [ $expected, null ] as $change ) {
                    $row = $this->rowWithoutTimestamp( $receiver->refresh() );
                    $browser->click( "a[href$='/sflow-receiver/edit/{$receiver->id}/vintid/1']" )
                        ->waitForText( 'Edit Sflow Receiver' );
                    $change ? $this->fillForm( $browser, $change ) : $this->assertFormShows( $browser, $expected );
                    $browser->press( 'Save Changes' )
                        ->waitForText( 'Sflow receiver updated.' )
                        ->assertPathIs( '/admin/interfaces/virtual/edit/1' );
                    $change ? $this->assertRowMatches( [ 'virtual_interface_id' => '1', ...$change ], $receiver )
                        : $this->assertSame( $row, $this->rowWithoutTimestamp( $receiver->refresh() ) );
                }
            }

            // delete it from the interface, and another from the list
            $this->deleteReceiver( $browser, $receiver );
            $browser->assertPathIs( '/admin/interfaces/virtual/edit/1' );
            $this->assertSame( [ $other->id => $before ], $this->rows( SflowReceiver::class ) );

            $receiver = SflowReceiver::create( [ 'virtual_interface_id' => 1, 'dst_ip' => '192.0.2.10', 'dst_port' => 6343 ] );
            $browser->visit( '/admin/interfaces/sflow-receiver/list' )
                ->waitFor( '#table-sflr_wrapper' )
                ->assertSee( '192.0.2.99' );
            $this->deleteReceiver( $browser, $receiver );
            $browser->assertPathIs( '/admin/interfaces/sflow-receiver/list' );
            $this->assertSame( [ $other->id => $before ], $this->rows( SflowReceiver::class ) );

            $this->assertSame( $interfaces, $this->rows( VirtualInterface::class ) );
        } );
    }

    private function deleteReceiver( Browser $browser, SflowReceiver $receiver ): void
    {
        $browser->click( "a[href$='/sflow-receiver/delete/{$receiver->id}']" );
        $this->waitForModal( $browser, '.bootbox' );
        $browser->press( 'Delete' )
            ->waitForText( 'Sflow receiver deleted.' );
    }
}

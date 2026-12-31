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

use IXP\Models\NetworkInfo;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

class NetworkInfoControllerTest extends DuskTestCase
{
    use FillsForms;

    public function testAddEditAndDelete(): void
    {
        NetworkInfo::where( 'vlanid', 2 )->delete();

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $others = $this->rows( NetworkInfo::class );
            $values = [ 'vlanid' => '2', 'protocol' => '4', 'network' => '198.51.100.0', 'masklen' => '24' ];

            // refused: what was entered is kept
            $browser->visit( '/admin/network-info/create' );
            $this->assertFormShows( $browser, [ 'vlanid' => '', 'protocol' => '', 'network' => '', 'masklen' => '' ] );
            $this->fillForm( $browser, [ ...$values, 'vlanid' => '1' ] );
            $browser->press( 'Create' )
                ->waitForText( 'already exists' );
            $this->assertFormShows( $browser, [ ...$values, 'vlanid' => '1' ] );
            $this->assertSame( $others, $this->rows( NetworkInfo::class ) );

            $this->fillForm( $browser, $values );
            $browser->press( 'Create' )
                ->waitForText( 'Network Information created.' )
                ->assertSee( '198.51.100.0' );
            $info = NetworkInfo::orderByDesc( 'id' )->firstOrFail();
            $this->assertRowMatches( $values, $info );
            $info->forceFill( [ 'rs1address' => '198.51.100.8', 'dnsfile' => 'example' ] )->save();

            // save changes, and then save it without changes
            foreach( [ $values, [ 'vlanid' => '2', 'protocol' => '6', 'network' => '2001:db8:3::', 'masklen' => '48' ] ] as $expected ) {
                $browser->visit( "/admin/network-info/edit/{$info->id}" );
                $this->fillForm( $browser, $expected );
                $this->save( $browser );
                $this->assertRowMatches( [ ...$expected, 'rs1address' => '198.51.100.8', 'dnsfile' => 'example' ], $info );
                $row = $this->rowWithoutTimestamp( $info );

                $browser->visit( "/admin/network-info/edit/{$info->id}" );
                $this->assertFormShows( $browser, $expected );
                $this->save( $browser );
                $this->assertSame( $row, $this->rowWithoutTimestamp( $info->refresh() ) );
            }

            $browser->visit( '/admin/network-info/list' )
                ->waitFor( '#table-list_wrapper' )
                ->clickLink( 'Peering LAN 2' )
                ->waitForLocation( '/admin/vlan/view/2' )
                ->visit( '/admin/network-info/list' )
                ->waitFor( '#table-list_wrapper' )
                ->click( "a[href$='/network-info/delete/{$info->id}']" );
            $this->waitForModal( $browser, '.bootbox' );
            $browser->press( 'Delete' )
                ->waitForText( 'Network Information deleted.' );
            $this->assertSame( $others, $this->rows( NetworkInfo::class ) );
        } );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Network Information updated.' );
    }
}

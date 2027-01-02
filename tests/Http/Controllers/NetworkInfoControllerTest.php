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

namespace Tests\Http\Controllers;

use IXP\Models\NetworkInfo;
use IXP\Models\Vlan;
use Tests\TestCase;

class NetworkInfoControllerTest extends TestCase
{
    private const array VALID = [ 'vlanid' => '1', 'protocol' => '4', 'network' => '192.0.2.0', 'masklen' => '24' ];

    public function testWhatIsRefused(): void
    {
        NetworkInfo::query()->delete();
        $this->actingAs( $this->getSuperUser() );

        foreach( [
            [ [ 'protocol' => '' ], 'protocol' ],
            [ [ 'protocol' => 'x' ], 'protocol' ],
            [ [ 'protocol' => '5' ], 'protocol' ],
            [ [ 'vlanid' => '' ], 'vlanid' ],
            [ [ 'vlanid' => '999' ], 'vlanid' ],
            [ [ 'network' => '' ], 'network' ],
            [ [ 'network' => '2001:db8::' ], 'network' ],
            [ [ 'network' => '192.0.2.0', 'protocol' => '6', 'masklen' => '64' ], 'network' ],
            [ [ 'masklen' => '15' ], 'masklen' ],
            [ [ 'masklen' => '30' ], 'masklen' ],
            [ [ 'network' => '2001:db8::', 'protocol' => '6', 'masklen' => '65' ], 'masklen' ],
        ] as [ $change, $field ] ) {
            $this->post( route( 'network-info@store' ), [ ...self::VALID, ...$change ] )->assertSessionHasErrors( $field );
        }
        $this->assertSame( 0, NetworkInfo::count() );

        // there is one for each VLAN and protocol
        $this->post( route( 'network-info@store' ), self::VALID )->assertSessionHasNoErrors()->assertRedirectToRoute( 'network-info@list' );
        $this->from( route( 'network-info@create' ) )->post( route( 'network-info@store' ), self::VALID )->assertRedirectToRoute( 'network-info@create' );
        $this->assertSame( 1, NetworkInfo::count() );
        $this->get( route( 'network-info@create' ) )->assertSee( 'and protocol (IPv4) already exists.' );
    }

    /**
     * Only public VLANs can be chosen, but a VLAN can be made private later.
     */
    public function testEditIfTheVlanIsPrivate(): void
    {
        Vlan::findOrFail( 1 )->forceFill( [ 'private' => true ] )->save();
        $this->actingAs( $this->getSuperUser() );

        $page = $this->get( route( 'network-info@edit', 1 ) )->assertOk()->getContent();
        $this->assertMatchesRegularExpression( '/<option value="1" selected="selected">Peering LAN 1</', $page );
        $this->assertDoesNotMatchRegularExpression( '/<option value="1"[^>]*>Peering LAN 1</', $this->get( route( 'network-info@create' ) )->getContent() );
    }

    public function testOnlySuperusers(): void
    {
        $before = NetworkInfo::orderBy( 'id' )->get()->toArray();
        foreach( [ $this->getCustUser(), $this->getCustAdminUser() ] as $user ) {
            $this->actingAs( $user );
            $this->get( route( 'network-info@list' ) )->assertRedirect( '' );
            $this->put( route( 'network-info@update', 1 ), [ ...self::VALID, 'masklen' => '26' ] )->assertRedirect( '' );
            $this->delete( route( 'network-info@delete', 1 ) )->assertRedirect( '' );
        }
        $this->assertSame( $before, NetworkInfo::orderBy( 'id' )->get()->toArray() );
    }
}

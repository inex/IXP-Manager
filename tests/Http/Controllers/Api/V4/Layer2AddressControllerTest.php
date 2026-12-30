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

namespace Tests\Http\Controllers\Api\V4;

use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use IXP\Events\Layer2Address\{ Added, Deleted };
use IXP\Models\Layer2Address;
use Tests\TestCase;

class Layer2AddressControllerTest extends TestCase
{
    /** Belongs to the customer of the CI customer users, and is on VLAN 1 */
    private const int VLI_ID = 6;

    /** The same customer's interface on VLAN 2 */
    private const int VLI_ON_ANOTHER_VLAN_ID = 7;

    /** Another customer's interface on VLAN 1 */
    private const int OTHER_CUSTOMERS_VLI_ID = 1;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        Event::fake( [ Added::class, Deleted::class ] );
        config()->set( 'ixp_fe.layer2-addresses.customer_can_edit', true );
    }

    public function testStoresAnyCommonFormat(): void
    {
        $this->actingAs( $this->getSuperUser() );

        foreach( [ '00:00:5E:00:53:01', '0000.5e00.5302', '00-00-5e-00-53-03', '00005E005304' ] as $i => $mac ) {
            $this->add( self::VLI_ID, $mac )->assertOk()->assertJson( [ 'success' => true ] );
            $this->assertSame( '00005e00530' . ( $i + 1 ), Layer2Address::latest( 'id' )->firstOrFail()->mac );
        }
        $this->assertSame( 4, Layer2Address::where( 'vlan_interface_id', self::VLI_ID )->count() );
        Event::assertDispatchedTimes( Added::class, 4 );
    }

    public function testRefusesInvalidAndDuplicateAddresses(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $this->add( self::VLI_ID, '00005e005301' );

        foreach( [ null, '', 'nonsense', '00:00:5e:00:53', '00:00:5e:00:53:01:02' ] as $mac ) {
            $this->add( self::VLI_ID, $mac )->assertOk()->assertJson( [ 'message' => 'Invalid or missing MAC addresses' ] );
        }

        $duplicate = [ 'message' => 'The MAC address already exists within this IXP VLAN' ];
        $this->add( self::VLI_ID, '00:00:5E:00:53:01' )->assertOk()->assertJson( $duplicate );
        $this->add( self::OTHER_CUSTOMERS_VLI_ID, '00:00:5E:00:53:01' )->assertOk()->assertJson( $duplicate );
        $this->assertSame( 1, Layer2Address::count() );

        // the same router may well be on two VLANs
        $this->add( self::VLI_ON_ANOTHER_VLAN_ID, '00005e005301' )->assertJson( [ 'success' => true ] );
        Event::assertDispatchedTimes( Added::class, 2 );
    }

    public function testCustomersOnlyChangeTheirOwnAndOnlyIfEnabled(): void
    {
        $own   = Layer2Address::create( [ 'mac' => '00005e005301', 'vlan_interface_id' => self::VLI_ID ] );
        $other = Layer2Address::create( [ 'mac' => '00005e005302', 'vlan_interface_id' => self::OTHER_CUSTOMERS_VLI_ID ] );
        config()->set( 'ixp_fe.layer2-addresses.customer_params.min_addresses', 0 );

        $this->actingAs( $this->getCustAdminUser( 'imcustadmin' ) );
        $this->add( self::OTHER_CUSTOMERS_VLI_ID, '00005e005303' )->assertForbidden();
        $this->deleteJson( route( 'l2-address@delete', $other ) )->assertForbidden();

        config()->set( 'ixp_fe.layer2-addresses.customer_can_edit', false );
        $this->add( self::VLI_ID, '00005e005303' )->assertNotFound();
        $this->deleteJson( route( 'l2-address@delete', $own ) )->assertNotFound();

        $this->assertSame( 2, Layer2Address::count() );
        Event::assertNotDispatched( Added::class );
        Event::assertNotDispatched( Deleted::class );
    }

    public function testLimitsApplyToCustomersOnly(): void
    {
        config()->set( 'ixp_fe.layer2-addresses.customer_params', [ 'min_addresses' => 1, 'max_addresses' => 2 ] );
        $macs = fn(): array => Layer2Address::where( 'vlan_interface_id', self::VLI_ID )->orderBy( 'mac' )->pluck( 'mac' )->all();

        $this->actingAs( $this->getCustUser( 'imcustuser' ) );
        foreach( [ '00005e005301', '00005e005302', '00005e005303' ] as $mac ) {
            $this->add( self::VLI_ID, $mac )->assertOk();
        }
        $this->assertSame( [ '00005e005301', '00005e005302' ], $macs() );

        foreach( Layer2Address::orderBy( 'mac' )->get() as $l2a ) {
            $this->deleteJson( route( 'l2-address@delete', $l2a ) )->assertOk();
        }
        $this->assertSame( [ '00005e005302' ], $macs() );

        $this->actingAs( $this->getSuperUser() );
        $this->add( self::VLI_ID, '00005e005303' );
        $this->add( self::VLI_ID, '00005e005304' );
        $this->assertCount( 3, $macs() );
        foreach( Layer2Address::all() as $l2a ) {
            $this->deleteJson( route( 'l2-address@delete', $l2a ) )->assertOk();
        }
        $this->assertSame( [], $macs() );
        Event::assertDispatchedTimes( Deleted::class, 4 );
    }

    private function add( int $vli, ?string $mac ): TestResponse
    {
        return $this->postJson( route( 'l2-address@create' ), [ 'vlan_interface_id' => $vli, 'mac' => $mac ] );
    }
}

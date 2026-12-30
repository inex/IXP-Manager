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

use IXP\Models\VlanInterface;
use Tests\TestCase;

class Layer2AddressControllerTest extends TestCase
{
    /** Belongs to the customer of the CI customer users */
    private const int VLI_ID = 6;

    private const int OTHER_CUSTOMERS_VLI_ID = 1;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        config()->set( 'ixp_fe.layer2-addresses.customer_can_edit', true );
    }

    /**
     * IXPs restrict /admin to their own addresses, so nothing a customer uses can be there.
     */
    public function testCustomersPageIsNotUnderAdmin(): void
    {
        $page = route( 'layer2-address@forCustomerVlanInterface', self::VLI_ID );
        $this->assertSame( '/layer2-address/vlan-interface/' . self::VLI_ID, parse_url( $page, PHP_URL_PATH ) );

        foreach( [ $this->getCustUser( 'imcustuser' ), $this->getCustAdminUser( 'imcustadmin' ) ] as $user ) {
            $this->actingAs( $user );

            $this->get( route( 'dashboard@index' ) )
                ->assertOk()
                ->assertSee( 'href="' . $page . '"', false )
                ->assertDontSee( '/admin/layer2-address', false );

            $this->get( $page )
                ->assertOk()
                ->assertViewIs( 'layer2-address.vlan-interface-cust' )
                ->assertDontSee( '/admin/', false );

            // where the page used to be
            $this->get( route( 'layer2-address@forVlanInterface', self::VLI_ID ) )->assertRedirect( $page );
        }
    }

    public function testCustomersOnlySeeTheirOwnAndOnlyIfEnabled(): void
    {
        $this->get( route( 'layer2-address@forCustomerVlanInterface', self::VLI_ID ) )->assertRedirectToRoute( 'login@showForm' );

        $this->actingAs( $this->getCustAdminUser( 'imcustadmin' ) );
        $this->get( route( 'layer2-address@forCustomerVlanInterface', self::OTHER_CUSTOMERS_VLI_ID ) )->assertRedirect( '' );

        config()->set( 'ixp_fe.layer2-addresses.customer_can_edit', false );
        $this->get( route( 'layer2-address@forCustomerVlanInterface', self::VLI_ID ) )->assertRedirect( '' );
        $this->get( route( 'dashboard@index' ) )->assertOk()->assertDontSee( 'layer2-address/vlan-interface', false );
    }

    public function testSuperuserPageStaysUnderAdmin(): void
    {
        $page = route( 'layer2-address@forVlanInterface', self::VLI_ID );
        $this->assertSame( '/admin/layer2-address/vlan-interface/' . self::VLI_ID, parse_url( $page, PHP_URL_PATH ) );

        $this->actingAs( $this->getSuperUser() );
        $this->get( $page )->assertOk()->assertViewIs( 'layer2-address.vlan-interface' );
        $this->get( route( 'layer2-address@forCustomerVlanInterface', self::VLI_ID ) )->assertRedirect( $page );

        $customer = VlanInterface::findOrFail( self::VLI_ID )->virtualInterface->customer;
        $this->get( route( 'customer@overview', $customer ) )
            ->assertOk()
            ->assertSee( 'href="' . $page . '"', false )
            ->assertDontSee( 'href="' . route( 'layer2-address@forCustomerVlanInterface', self::VLI_ID ) . '"', false );
    }
}

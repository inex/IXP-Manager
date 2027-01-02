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

use Illuminate\Support\Facades\Event;
use IXP\Events\Customer\BillingDetailsChanged;
use IXP\Models\Customer;
use Tests\TestCase;

/**
 * Test who can change the details on a customer's dashboard. The Dusk test of the same name tests the forms.
 */
class DashboardControllerTest extends TestCase
{
    public function testOnlyCustomerAdminsCanUpdateDetails(): void
    {
        foreach( [ 'dashboard@store-noc-details', 'dashboard@store-billing-details' ] as $route ) {
            $this->post( route( $route ) )->assertRedirectToRoute( 'login@showForm' );
        }

        foreach( [ $this->getCustUser(), $this->getSuperUser() ] as $user ) {
            foreach( [ 'dashboard@store-noc-details', 'dashboard@store-billing-details' ] as $route ) {
                $this->actingAs( $user )->post( route( $route ) )->assertForbidden();
            }
        }
    }

    public function testBillingDetailsChangedEvent(): void
    {
        Event::fake( [ BillingDetailsChanged::class ] );

        $this->actingAs( $this->getCustAdminUser() )
            ->post( route( 'dashboard@store-billing-details' ), [ 'billingTownCity' => 'Cork' ] )
            ->assertRedirectToRoute( 'dashboard@index', [ 'tab' => 'details' ] );

        Event::assertDispatched( fn( BillingDetailsChanged $e ): bool => !$e->ocbd->billingTownCity && $e->cbd->billingTownCity === 'Cork' );
    }

    /**
     * The form is hidden from customers that are billed by their reseller.
     */
    public function testBillingDetailsRefusedIfBilledByReseller(): void
    {
        $user = $this->getCustAdminUser();
        Customer::findOrFail( $user->custid )->forceFill( [ 'reseller' => 1 ] )->save();
        config()->set( 'ixp.reseller.enabled', true );

        // resold, but billed by the IXP
        config()->set( 'ixp.reseller.no_billing', false );
        $this->actingAs( $user )->post( route( 'dashboard@store-billing-details' ), [ 'billingTownCity' => 'Cork' ] )
            ->assertRedirectToRoute( 'dashboard@index', [ 'tab' => 'details' ] );

        config()->set( 'ixp.reseller.no_billing', true );
        $this->actingAs( $user )->post( route( 'dashboard@store-billing-details' ), [ 'billingTownCity' => 'Galway' ] )
            ->assertForbidden();
        $this->assertSame( 'Cork', Customer::findOrFail( $user->custid )->companyBillingDetail->billingTownCity );
    }
}

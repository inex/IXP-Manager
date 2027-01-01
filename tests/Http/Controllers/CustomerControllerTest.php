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

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use IXP\Models\Cabinet;
use IXP\Models\CompanyBillingDetail;
use IXP\Models\CompanyRegisteredDetail;
use IXP\Models\Customer;
use IXP\Models\Location;
use IXP\Models\PatchPanel;
use IXP\Models\PatchPanelPort;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    public function testCannotDeleteResellerWithCustomers()
    {
        $resellerRegisteredDetails = new CompanyRegisteredDetail();
        $resellerRegisteredDetails->save();
        $resellerBillingDetails = new CompanyBillingDetail();
        $resellerBillingDetails->save();

        $reseller = new Customer();
        $reseller->isReseller = true;
        $reseller->company_registered_detail_id = $resellerRegisteredDetails->id;
        $reseller->company_billing_details_id = $resellerBillingDetails->id;
        $reseller->save();

        $resoldCustomer = new Customer();
        $resoldCustomer->reseller = $reseller->id;
        $resoldCustomer->save();

        $this->actingAs($this->getSuperUser());

        // Can't go to delete-recap if they are a reseller with reseller customers
        $this
            ->get( route("customer@delete-recap", ['cust' => $reseller->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@overview", ['cust' => $reseller->id] ) );

        $this
            ->get( route("customer@overview", ['cust' => $reseller->id] ) )
            ->assertStatus(200)
            ->assertSee("This customer is a reseller still associated with active resold customers. Please ".
                " disassociate their customers before proceeding with deleting the reselling customer.");

        // Can't go to delete if they are a reseller with reseller customers
        $this
            ->delete( route("customer@delete", ['cust' => $reseller->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@overview", ['cust' => $reseller->id] ) );

        $this
            ->get( route("customer@overview", ['cust' => $reseller->id] ) )
            ->assertStatus(200)
            ->assertSee("This customer is a reseller still associated with active resold customers. Please ".
                " disassociate their customers before proceeding with deleting the reselling customer.");

        // We can go to delete-recap when the resold customer is dissociated
        $resoldCustomer->reseller = null;
        $resoldCustomer->save();

        $this
            ->get( route("customer@delete-recap", ['cust' => $reseller->id] ) )
            ->assertStatus(200);

        // We can proceed with the delete delete-recap when the resold customer is dissociated

        $this
            ->delete( route("customer@delete", ['cust' => $reseller->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@list" ) );

        $this->assertNull(Customer::find($reseller->id));
    }

    public function testCannotDeleteCustomerWithActivePatchPanelPorts()
    {
        $regDetail = new CompanyRegisteredDetail();
        $regDetail->save();

        $billingDetail = new CompanyBillingDetail();
        $billingDetail->save();

        $customer = new Customer();
        $customer->company_registered_detail_id = $regDetail->id;
        $customer->company_billing_details_id = $billingDetail->id;
        $customer->save();

        $location = new Location();
        $location->save();

        $cabinet = new Cabinet();
        $cabinet->locationid = $location->id;
        $cabinet->save();

        $pp = new PatchPanel();
        $pp->cabinet_id = $cabinet->id;
        $pp->save();

        $ppp = new PatchPanelPort();
        $ppp->customer_id = $customer->id;
        $ppp->patch_panel_id = $pp->id;
        $ppp->save();
        $this->actingAs($this->getSuperUser());

        // Can't go to delete-recap if they have active patch panel ports
        $this
            ->get( route("customer@delete-recap", ['cust' => $customer->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@overview", ['cust' => $customer->id] ) );

        $this
            ->get( route("customer@overview", ['cust' => $customer->id] ) )
            ->assertStatus(200)
            ->assertSee("This customer has active patch panel ports. Please cease "
                . "these (or set them to awaiting cease and unset the customer link in the patch panel "
                . "port) to proceed with deleting this customer.");

        // Can't go to delete if they have active patch panel ports
        $this
            ->delete( route("customer@delete", ['cust' => $customer->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@overview", ['cust' => $customer->id] ) );

        $this
            ->get( route("customer@overview", ['cust' => $customer->id] ) )
            ->assertStatus(200)
            ->assertSee("This customer has active patch panel ports. Please cease "
                . "these (or set them to awaiting cease and unset the customer link in the patch panel "
                . "port) to proceed with deleting this customer.");

        // We can go to delete-recap when the patch panel port is not associated with customer
        $ppp->customer_id = null;
        $ppp->save();

        $this
            ->get( route("customer@delete-recap", ['cust' => $customer->id] ) )
            ->assertStatus(200);

        // We can proceed with delete then too
        $this
            ->delete( route("customer@delete", ['cust' => $customer->id] ) )
            ->assertStatus(302)
            ->assertRedirect( route("customer@list") );

        $this->assertNull(Customer::find($customer->id));
    }

    /**
     * The IXP keeps the billing details of resold customers, unless their reseller bills them.
     */
    public function testBillingDetailsOfResoldCustomer(): void
    {
        $customer = Customer::findOrFail( 5 );
        $customer->forceFill( [ 'reseller' => 1 ] )->save();
        config()->set( 'ixp.reseller.enabled', true );
        $this->actingAs( $this->getSuperUser() );

        foreach( [ 'Cork' => false, 'Galway' => true ] as $city => $billedByReseller ) {
            config()->set( 'ixp.reseller.no_billing', $billedByReseller );

            $page = $this->get( route( 'customer@billing-registration', $customer ) )->assertOk();
            $billedByReseller
                ? $page->assertDontSee( 'name="billingTownCity"', false )
                : $page->assertSee( 'name="billingTownCity"', false );

            $this->post( route( 'customer@store-billing-and-reg-details', $customer ), [ 'townCity' => $city, 'billingTownCity' => $city ] )
                ->assertSessionHasNoErrors()
                ->assertRedirectToRoute( 'customer@overview', [ 'cust' => $customer->id, 'tab' => 'details' ] );
            $this->assertSame( $city, $customer->companyRegisteredDetail()->firstOrFail()->townCity );
            $this->assertSame( 'Cork', $customer->companyBillingDetail()->firstOrFail()->billingTownCity );
        }
    }

    /**
     * Only the NOC details that a customer has are shown, without empty brackets or separators for the others.
     */
    public function testNocContactOnDetailPage(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $none = [ 'nocemail' => null, 'nocphone' => null, 'nochours' => null, 'noc24hphone' => null, 'nocwww' => null ];

        foreach( [
            'noc@example.com'               => [ 'nocemail' => 'noc@example.com' ],
            '+353 1 000 0001'               => [ 'nocphone' => '+353 1 000 0001' ],
            'noc@example.com / 24x7'        => [ 'nocemail' => 'noc@example.com', 'nochours' => '24x7' ],
            'noc@example.com / +353 1 000 0001 (8x5) / +353 1 000 0002 (24/7) / https://noc.example.com/' => [
                'nocemail' => 'noc@example.com', 'nocphone' => '+353 1 000 0001', 'nochours' => '8x5', 'noc24hphone' => '+353 1 000 0002', 'nocwww' => 'https://noc.example.com/',
            ],
            ''                              => [],
        ] as $expected => $details ) {
            Customer::whereId( 2 )->update( array_merge( $none, $details ) );

            $page = preg_replace( '/\s+/', ' ', strip_tags( (string)$this->get( route( 'customer@detail', [ 'cust' => 2 ] ) )->assertOk()->getContent() ) );
            $expected === ''
                ? $this->assertStringNotContainsString( 'NOC&nbsp;Contact', $page )
                : $this->assertMatchesRegularExpression( '#NOC&nbsp;Contact: ' . preg_quote( $expected, '#' ) . ' (?![/(])#', $page );
        }
    }

    /**
     * A customer without a website has no empty link, nor a dash before when they joined.
     */
    public function testWebsiteOnDetailPage(): void
    {
        foreach( [ 'https://www.example.com/', '' ] as $website ) {
            Customer::whereId( 2 )->update( [ 'corpwww' => $website ] );

            $page = (string)$this->get( route( 'customer@detail', [ 'cust' => 2 ] ) )->assertOk()->getContent();
            $text = preg_replace( '/\s+/', ' ', strip_tags( $page ) );
            $this->assertStringNotContainsString( 'href=""', $page );
            $this->assertStringContainsString( $website === '' ? ' Joined 2014' : ' www.example.com - joined 2014', $text );
        }
    }

    /**
     * The numbers on the dashboard, and the list of tags, open what they say, whatever filters the list had before.
     */
    public function testListFromOtherPages(): void
    {
        $this->actingAs( $this->getSuperUser() );
        config()->set( 'ixp.reseller.enabled', true );
        Customer::whereId( 3 )->update( [ 'status' => Customer::STATUS_SUSPENDED ] );
        Customer::whereId( 5 )->update( [ 'dateleave' => '2020-01-01' ] );

        $rows  = function( string $url ): int {
            preg_match_all( '#customer/overview/(\d+)"#', explode( '<tbody>', (string)$this->get( $url )->assertOk()->getContent() )[ 1 ], $customers );
            return count( array_unique( $customers[ 1 ] ) );
        };
        $links = function( string $page ): array {
            preg_match_all( '#<a [^>]*href="([^"]*customer/list\?[^"]*)"[^>]*>\s*(\d*)#', (string)$this->get( $page )->assertOk()->getContent(), $found );
            return array_combine( array_map( html_entity_decode( ... ), $found[ 1 ] ), $found[ 2 ] );
        };
        $filtered = '/admin/customer/list?type=' . Customer::TYPE_PROBONO . '&state=' . Customer::STATUS_NOTCONNECTED . '&tag=2&current-only=1&reseller-type=resold';

        $numbers = $links( '/admin/dashboard?refresh_cache=1' );
        $this->assertGreaterThan( 1, count( $numbers ) );
        foreach( $numbers as $url => $number ) {
            $this->assertSame( 0, $rows( $filtered ) );
            $this->assertSame( (int)$number, $rows( $url ), $url );
        }

        $tags = array_keys( $links( '/admin/customer-tag/list' ) );
        $this->assertGreaterThan( 1, count( $tags ) );
        foreach( $tags as $url ) {
            $this->assertSame( 0, $rows( $filtered ) );
            $this->assertSame( DB::table( 'cust_to_cust_tag' )->where( 'customer_tag_id', preg_replace( '/.*tag=(\d+).*/', '$1', $url ) )->count(), $rows( $url ), $url );
        }
    }

    /**
     * The help on populating the form from PeeringDB is the documentation of the version that is installed.
     */
    public function testPeeringDbHelp(): void
    {
        $this->actingAs( $this->getSuperUser() )->get( route( 'customer@create' ) )->assertOk()
            ->assertSee( 'href="https://docs.ixpmanager.org/' . DOCUMENTATION_VERSION . '/features/peeringdb/#population-of-data-when-adding-customers"', false );
    }
}

<?php
/*
 * Copyright (C) 2009 - 2025 Internet Neutral Exchange Association Company Limited By Guarantee.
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

use IXP\Models\{
    CompanyBillingDetail,
    CompanyRegisteredDetail,
    ConsoleServer,
    ConsoleServerConnection,
    Contact,
    Customer,
    CustomerNote,
    PatchPanelPort,
    PatchPanelPortHistory,
    RouteServerFilter,
    User,
    VirtualInterface,
    Vlan
};

use Tests\DuskTestCase;
use Tests\Trait\CreatesPatchPanels;
use Tests\Trait\FillsForms;
use Tests\Trait\ModifiesEnv;
use Laravel\Dusk\Browser;
use IXP\Models\IrrdbConfig;

/**
 * Test creating (associate and full members), editing and deleting customers, their billing and registration
 * details, and the tabs of the overview page and dashboard.
 */
class CustomerControllerTest extends DuskTestCase
{
    use CreatesPatchPanels;
    use FillsForms;
    use ModifiesEnv;

    /**
     * Changing member type removes NOC + peering details section, and alters required fields.
     */
    public function testCustomerTypeAltersRequiredFields(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visitRoute( 'customer@create' );
            $browser->assertSee("Peering Details");
            $browser->assertSee("NOC Details");
            $this->assertTrue($browser->element('input[name=autsys]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=peeringemail]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=nocemail]')->getDomProperty('required'));

            $browser->select('type', (string) Customer::TYPE_ASSOCIATE);
            $browser->waitUntilMissing("input[name=autsys]");
            $browser->waitUntilMissing("input[name=peeringemail]");
            $browser->waitUntilMissing("input[name=nocemail]");
            $this->assertFalse($browser->element('input[name=autsys]')->getDomProperty('required'));
            $this->assertFalse($browser->element('input[name=peeringemail]')->getDomProperty('required'));
            $this->assertFalse($browser->element('input[name=nocemail]')->getDomProperty('required'));
            $browser->assertDontSee("Peering Details");
            $browser->assertDontSee("NOC Details");

            $browser->select('type', (string) Customer::TYPE_FULL)
                ->waitForInput("autsys")
                ->waitForInput("peeringemail")
                ->waitForInput("nocemail");
            $this->assertTrue($browser->element('input[name=autsys]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=peeringemail]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=nocemail]')->getDomProperty('required'));
            $browser->assertSee("Peering Details");
            $browser->assertSee("NOC Details");

            $browser->select('type', (string) Customer::TYPE_INTERNAL)
                ->waitForInput("autsys")
                ->waitForInput("peeringemail")
                ->waitForInput("nocemail");
            $this->assertTrue($browser->element('input[name=autsys]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=peeringemail]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=nocemail]')->getDomProperty('required'));
            $browser->assertSee("Peering Details");
            $browser->assertSee("NOC Details");

            $browser->select('type', (string) Customer::TYPE_PROBONO)
                ->waitForInput("autsys")
                ->waitForInput("peeringemail")
                ->waitForInput("nocemail");
            $this->assertTrue($browser->element('input[name=autsys]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=peeringemail]')->getDomProperty('required'));
            $this->assertTrue($browser->element('input[name=nocemail]')->getDomProperty('required'));
            $browser->assertSee("Peering Details");
            $browser->assertSee("NOC Details");
        });
    }
    /**
     * Test form submission of a new associate member works
     */
    public function testAddAssociate(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser
                ->visit('/logout')
                ->visit('/login')
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visitRoute( 'customer@create' )
                ->assertSee(ucfirst(config('ixp_fe.lang.customer.many')) . ' / Create')
                ->assertSee("Peering Details")
                ->assertSee("NOC Details")
                ->type("name", "Esteemed Associate")
                ->select("type", (string) Customer::TYPE_ASSOCIATE)
                ->waitUntilMissingText("Peering Details")
                ->waitUntilMissingText("NOC Details")
                ->type("shortname", "ea")
                ->type("corpwww", "https://associate.local")
                ->keys('input[name=datejoin]', '25', '12', '2026')
                ->select("status", (string) Customer::STATUS_NORMAL)
                ->type("abbreviatedName", "estas")
                ->press("Create")
                ->waitForText('Customer created.')
            ;

            $customer = Customer::orderBy('id', 'desc')->limit(1)->first();
            $this->assertEquals("Esteemed Associate", $customer->name);
            $this->assertEquals("ea", $customer->shortname);
            $this->assertEquals(Customer::TYPE_ASSOCIATE, $customer->type);
            $this->assertEquals("https://associate.local", $customer->corpwww);
            $this->assertEquals(Customer::STATUS_NORMAL, $customer->status);
            $this->assertEquals("estas", $customer->abbreviatedName);

            $this->assertNull($customer->autsys);
            $this->assertNull($customer->maxprefixes);
            $this->assertNull($customer->maxprefixesv6);
            $this->assertNull($customer->peeringemail);
            $this->assertNull($customer->peeringmacro);
            $this->assertNull($customer->peeringmacrov6);
            $this->assertNull($customer->peeringpolicy);
            $this->assertNull($customer->irrdb);
            $this->assertEquals(1, $customer->activepeeringmatrix); // selected by default..

            $this->assertNull($customer->nocphone);
            $this->assertNull($customer->noc24hphone);
            $this->assertNull($customer->nocemail);
            $this->assertNull($customer->nochours);
            $this->assertNull($customer->nocwww);

            $billingDetail = $customer->companyBillingDetail;
            $this->assertNull($billingDetail->billingContactName);
            $this->assertNull($billingDetail->billingAddress1);
            $this->assertNull($billingDetail->billingAddress2);
            $this->assertNull($billingDetail->billingAddress3);
            $this->assertNull($billingDetail->billingTownCity);
            $this->assertNull($billingDetail->billingPostcode);
            $this->assertNull($billingDetail->billingCountry);
            $this->assertNull($billingDetail->billingEmail);
            $this->assertNull($billingDetail->billingTelephone);
            $this->assertNull($billingDetail->vatNumber);
            $this->assertNull($billingDetail->vatRate);
            $this->assertEquals(0, $billingDetail->purchaseOrderRequired);
            $this->assertNull($billingDetail->purchaseOrderNumber);
            $this->assertNull($billingDetail->invoiceMethod);
            $this->assertNull($billingDetail->invoiceEmail);
            $this->assertNull($billingDetail->billingFrequency);
            $this->assertNull($billingDetail->notes);
            $this->assertNotNull($billingDetail->created_at);
            $this->assertNotNull($billingDetail->updated_at);

            $registrationDetail = $customer->companyRegisteredDetail;
            $this->assertEquals("Esteemed Associate", $registrationDetail->registeredName);
            $this->assertNull($registrationDetail->companyNumber);
            $this->assertNull($registrationDetail->jurisdiction);
            $this->assertNull($registrationDetail->address1);
            $this->assertNull($registrationDetail->address2);
            $this->assertNull($registrationDetail->address3);
            $this->assertNull($registrationDetail->townCity);
            $this->assertNull($registrationDetail->postcode);
            $this->assertNull($registrationDetail->country);
            $this->assertNull($registrationDetail->notes);
            $this->assertNotNull($registrationDetail->created_at);
            $this->assertNotNull($registrationDetail->updated_at);

            $browser->waitForRoute('customer@billing-registration', ['cust' => $customer->id])
                ->assertSee("Customer created.")
            ;
        } );
    }

    /**
     * Test form submission of a new associate member works
     */
    public function testAddFullMember(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser
                ->visit('/logout')
                ->visit('/login')
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visitRoute( 'customer@create' )
                ->assertSee(ucfirst(config('ixp_fe.lang.customer.many')) . ' / Create')
                ->assertSee("Peering Details")
                ->assertSee("NOC Details")

                ->type("name", "Esteemed Full Member")
                ->select("type", (string) Customer::TYPE_FULL)

                ->type("shortname", "ef")
                ->type("corpwww", "https://member.local")
                ->keys('input[name=datejoin]', '25', '12', '2026')

                ->select("status", (string) Customer::STATUS_NORMAL)
                ->type("abbreviatedName", "member")

                // Peering details
                ->type("autsys", "1234")
                ->type("maxprefixes", "101")
                ->type("maxprefixesv6", "202")
                ->type("peeringemail", "peering@member.local")
                ->type("peeringmacro", "AS-PEER")
                ->type("peeringmacrov6", "AS-PEERV6")
                ->select("peeringpolicy", (string) Customer::PEERING_POLICY_OPEN)
                ->select("irrdb", "1") //
                ->check("activepeeringmatrix")

                // NOC info
                ->type("nocphone", "089 011 0123")
                ->type("noc24hphone", "089 011 0999")
                ->type("nocemail", "noc@member.local")
                ->select("nochours", Customer::NOC_HOURS_8x5)
                ->type("nocwww", "https://noc.member.local")

                ->press("Create")
                ->waitForText('Customer created.')
            ;

            $customer = Customer::orderBy('id', 'desc')->limit(1)->first();
            $this->assertEquals("Esteemed Full Member", $customer->name);
            $this->assertEquals(Customer::TYPE_FULL, $customer->type);
            $this->assertEquals("ef", $customer->shortname);
            $this->assertEquals("https://member.local", $customer->corpwww);
            $this->assertEquals(Customer::STATUS_NORMAL, $customer->status);
            $this->assertEquals("member", $customer->abbreviatedName);
            $this->assertRowMatches( [
                'datejoin'            => '2026-12-25',
                'dateleave'           => '',
                'autsys'              => 1234,
                'maxprefixes'         => 101,
                'maxprefixesv6'       => 202,
                'peeringemail'        => 'peering@member.local',
                'peeringmacro'        => 'AS-PEER',
                'peeringmacrov6'      => 'AS-PEERV6',
                'peeringpolicy'       => Customer::PEERING_POLICY_OPEN,
                'irrdb'               => 1,
                'activepeeringmatrix' => true,
                'peeringdb_oauth'     => true,
                'nocphone'            => '089 011 0123',
                'noc24hphone'         => '089 011 0999',
                'nocemail'            => 'noc@member.local',
                'nochours'            => Customer::NOC_HOURS_8x5,
                'nocwww'              => 'https://noc.member.local',
            ], $customer );

            $billingDetail = $customer->companyBillingDetail;
            $this->assertNull($billingDetail->billingContactName);
            $this->assertNull($billingDetail->billingAddress1);
            $this->assertNull($billingDetail->billingAddress2);
            $this->assertNull($billingDetail->billingAddress3);
            $this->assertNull($billingDetail->billingTownCity);
            $this->assertNull($billingDetail->billingPostcode);
            $this->assertNull($billingDetail->billingCountry);
            $this->assertNull($billingDetail->billingEmail);
            $this->assertNull($billingDetail->billingTelephone);
            $this->assertNull($billingDetail->vatNumber);
            $this->assertNull($billingDetail->vatRate);
            $this->assertEquals(0, $billingDetail->purchaseOrderRequired);
            $this->assertNull($billingDetail->purchaseOrderNumber);
            $this->assertNull($billingDetail->invoiceMethod);
            $this->assertNull($billingDetail->invoiceEmail);
            $this->assertNull($billingDetail->billingFrequency);
            $this->assertNull($billingDetail->notes);
            $this->assertNotNull($billingDetail->created_at);
            $this->assertNotNull($billingDetail->updated_at);

            $registrationDetail = $customer->companyRegisteredDetail;
            $this->assertEquals("Esteemed Full Member", $registrationDetail->registeredName);
            $this->assertNull($registrationDetail->companyNumber);
            $this->assertNull($registrationDetail->jurisdiction);
            $this->assertNull($registrationDetail->address1);
            $this->assertNull($registrationDetail->address2);
            $this->assertNull($registrationDetail->address3);
            $this->assertNull($registrationDetail->townCity);
            $this->assertNull($registrationDetail->postcode);
            $this->assertNull($registrationDetail->country);
            $this->assertNull($registrationDetail->notes);
            $this->assertNotNull($registrationDetail->created_at);
            $this->assertNotNull($registrationDetail->updated_at);
        } );
    }

    /**
     * Every field of the edit form is saved as entered, shown again as saved, and can be changed or cleared.
     */
    public function testEdit(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $customer = Customer::findOrFail( 2 );
            $others   = $this->rows( Customer::class, 2 );
            $details  = [ $this->rows( CompanyBillingDetail::class ), $this->rows( CompanyRegisteredDetail::class ) ];

            // 1. change every field
            $fields = [
                'name'                => 'Acme & Sons "Net" <1>',
                'type'                => Customer::TYPE_PROBONO,
                'shortname'           => 'acme1',
                'corpwww'             => 'https://www.example.com/?a=1&b=2',
                'datejoin'            => '2020-02-03',
                'dateleave'           => '2025-04-05',
                'status'              => Customer::STATUS_SUSPENDED,
                'MD5Support'          => Customer::MD5_SUPPORT_MANDATORY,
                'abbreviatedName'     => "Acme's & <1>",
                'autsys'              => 64496,
                'maxprefixes'         => 11,
                'maxprefixesv6'       => 12,
                'peeringemail'        => 'peering+1@example.com',
                'peeringmacro'        => 'AS64496:AS-ACME',
                'peeringmacrov6'      => 'AS-ACME-V6',
                'peeringpolicy'       => Customer::PEERING_POLICY_SELECTIVE,
                'irrdb'               => 3,
                'activepeeringmatrix' => false,
                'nocphone'            => '+353 1 123 4567',
                'noc24hphone'         => '+353 1 765 4321',
                'nocemail'            => 'noc+1@example.com',
                'nochours'            => Customer::NOC_HOURS_12x7,
                'nocwww'              => 'https://noc.example.com/?a=1&b=2',
            ];
            $browser->visit( route( 'customer@edit', $customer ) );
            $this->fillForm( $browser, $fields );
            $this->saveCustomer( $browser );
            $this->assertRowMatches( $fields, $customer );
            $this->assertSame( 1, $customer->lastupdatedby );

            // 2. the form shows what was saved, and saving it without changes changes nothing
            $saved = $this->rowWithoutTimestamp( $customer );
            $browser->visit( route( 'customer@edit', $customer ) );
            $this->assertFormShows( $browser, $fields );
            $this->saveCustomer( $browser );
            $this->assertSame( $saved, $this->rowWithoutTimestamp( $customer->refresh() ) );

            // 3. clear everything optional, change the dropdowns, and tick the box that was not ticked
            $changes = [
                'type'                => Customer::TYPE_FULL,
                'corpwww'             => '',
                'dateleave'           => '',
                'status'              => Customer::STATUS_NORMAL,
                'MD5Support'          => Customer::MD5_SUPPORT_NO,
                'maxprefixes'         => '',
                'maxprefixesv6'       => '',
                'peeringmacro'        => '',
                'peeringmacrov6'      => '',
                'peeringpolicy'       => Customer::PEERING_POLICY_CLOSED,
                'irrdb'               => 13,
                'activepeeringmatrix' => true,
                'nocphone'            => '',
                'noc24hphone'         => '',
                'nochours'            => Customer::NOC_HOURS_24x7,
                'nocwww'              => '',
            ];
            $browser->visit( route( 'customer@edit', $customer ) );
            $this->fillForm( $browser, $changes );
            $this->saveCustomer( $browser );
            $this->assertRowMatches( [ ...$fields, ...$changes ], $customer );

            // 4. nothing else has changed
            $this->assertSame( $others, $this->rows( Customer::class, 2 ) );
            $this->assertSame( $details, [ $this->rows( CompanyBillingDetail::class ), $this->rows( CompanyRegisteredDetail::class ) ] );
        } );
    }

    /**
     * A form that is refused shows why, keeps what was entered, and saves nothing.
     */
    public function testEditValidation(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $before = $this->rows( Customer::class );
            $fields = [
                'name'                => 'Not to be saved',
                'shortname'           => 'imagine', // in use by customer 5
                'dateleave'           => '2025-04-05',
                'MD5Support'          => Customer::MD5_SUPPORT_PREFERRED,
                'peeringmacro'        => 'NOT-A-MACRO',
                'irrdb'               => 3,
                'activepeeringmatrix' => false,
                'nocphone'            => 'phone',
            ];

            $browser->visit( route( 'customer@edit', 2 ) );
            $this->fillForm( $browser, $fields );
            $browser->press( 'Save Changes' )
                ->waitForText( 'The shortname has already been taken' )
                ->assertSee( 'The peeringmacro format is invalid' )
                ->assertSee( 'The nocphone format is invalid' );

            $this->assertFormShows( $browser, $fields );
            $this->assertSame( $before, $this->rows( Customer::class ) );
        } );
    }

    /**
     * The options which exist only with reseller mode or PeeringDB OAuth enabled.
     */
    public function testEditResellerAndPeeringDb(): void
    {
        $this->overrideEnv( [ 'IXP_RESELLER_ENABLED' => 'true', 'AUTH_PEERINGDB_ENABLED' => 'true' ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $reseller = Customer::findOrFail( 3 );
            $resold   = Customer::findOrFail( 2 );

            // make customer 3 a reseller, and stop its users logging in with PeeringDB
            $fields = [ 'isReseller' => true, 'peeringdb_oauth' => false ];
            $browser->visit( route( 'customer@edit', $reseller ) )
                ->assertMissing( '#reseller-area' );
            $this->fillForm( $browser, $fields );
            $this->saveCustomer( $browser );
            $this->assertRowMatches( $fields, $reseller );

            $saved = $this->rowWithoutTimestamp( $reseller );
            $browser->visit( route( 'customer@edit', $reseller ) );
            $this->assertFormShows( $browser, [ ...$fields, 'isResold' => false ] );
            $this->saveCustomer( $browser );
            $this->assertSame( $saved, $this->rowWithoutTimestamp( $reseller->refresh() ) );

            // make customer 2 one of its resold customers. A customer cannot be both.
            $browser->visit( route( 'customer@edit', $resold ) )
                ->check( 'isReseller' )
                ->check( 'isResold' )
                ->waitFor( '#reseller-area' )
                ->assertNotChecked( 'isReseller' )
                ->press( 'Save Changes' )
                ->waitForText( 'Please choose a reseller' );
            $this->assertNull( $resold->refresh()->reseller );
            $browser->select( 'reseller', $reseller->id );
            $this->saveCustomer( $browser );
            $this->assertRowMatches( [ 'reseller' => $reseller->id, 'isReseller' => false ], $resold );

            $saved = $this->rowWithoutTimestamp( $resold );
            $browser->visit( route( 'customer@edit', $resold ) )
                ->waitFor( '#reseller-area' );
            $this->assertFormShows( $browser, [ 'isResold' => true, 'reseller' => $reseller->id, 'isReseller' => false, 'peeringdb_oauth' => true ] );
            $this->saveCustomer( $browser );
            $this->assertSame( $saved, $this->rowWithoutTimestamp( $resold->refresh() ) );

            // the reseller cannot stop being one while it has resold customers
            $browser->visit( route( 'customer@edit', $reseller ) );
            $this->fillForm( $browser, [ 'isReseller' => false ] );
            $browser->press( 'Save Changes' )
                ->waitForText( 'You can not change the reseller state because this customer still has resold customers.' );
            $this->assertRowMatches( [ 'isReseller' => true ], $reseller );

            // undo both
            $browser->visit( route( 'customer@edit', $resold ) );
            $this->fillForm( $browser, [ 'isResold' => false ] );
            $browser->waitUntilMissing( '#reseller-area' );
            $this->saveCustomer( $browser );
            $this->assertNull( $resold->refresh()->reseller );

            $browser->visit( route( 'customer@edit', $reseller ) );
            $this->fillForm( $browser, [ 'isReseller' => false, 'peeringdb_oauth' => true ] );
            $this->saveCustomer( $browser );
            $this->assertRowMatches( [ 'isReseller' => false, 'peeringdb_oauth' => true ], $reseller );
        } );
    }

    /**
     * Every field of the billing and registration details is saved as entered, shown again, and can be cleared.
     */
    public function testBillingAndRegistrationDetails(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $customer     = Customer::findOrFail( 2 );
            $billing      = $customer->companyBillingDetail;
            $registration = $customer->companyRegisteredDetail;
            $others       = fn(): array => [
                $this->rows( CompanyBillingDetail::class, $billing->id ),
                $this->rows( CompanyRegisteredDetail::class, $registration->id ),
                $this->rows( Customer::class ),
            ];
            $before = $others();

            $registrationFields = [
                'registeredName' => 'Acme & Sons "Networks" Ltd',
                'companyNumber'  => 'IE-123',
                'address1'       => "1 O'Connell St & Co",
                'address2'       => 'Floor <2>',
                'address3'       => 'Unit "3"',
                'townCity'       => 'Dublin',
                'postcode'       => 'D01 AB12',
                'country'        => 'IE',
                'notes'          => "Registration **notes** & <more>\n> it's quoted",
            ];
            $billingFields = [
                'billingContactName'    => "Pat O'Example",
                'billingAddress1'       => '5 Billing Rd & Co',
                'billingAddress2'       => 'Floor <6>',
                'billingAddress3'       => 'Unit "7"',
                'billingTownCity'       => 'London',
                'billingPostcode'       => 'AB1 2CD',
                'billingCountry'        => 'GB',
                'billingEmail'          => 'billing+1@example.com',
                'billingTelephone'      => '+44 20 1234 5678',
                'billingFrequency'      => CompanyBillingDetail::BILLING_FREQUENCY_QUARTERLY,
                'purchaseOrderRequired' => true,
                'purchaseOrderNumber'   => 'PO "1" & 2',
                'invoiceMethod'         => CompanyBillingDetail::INVOICE_METHOD_POST,
                'invoiceEmail'          => 'invoices@example.com, accounts@example.com',
                'vatRate'               => '23% & up',
                'vatNumber'             => 'IE1234567X',
            ];
            $billingNotes = "Billing **notes** & <more>\n> it's quoted";
            $url          = route( 'customer@billing-registration', $customer );

            // 1. fill in every field. The jurisdiction can be typed, as well as chosen.
            $browser->visit( $url );
            $this->fillForm( $browser, [ ...$registrationFields, ...$billingFields, 'billingNotes' => $billingNotes ] );
            $this->typeJurisdiction( $browser, 'Ireland & "North"' );
            $registrationFields[ 'jurisdiction' ] = 'Ireland & "North"';
            $this->saveBilling( $browser, $customer );

            $this->assertRowMatches( $registrationFields, $registration );
            $this->assertRowMatches( [ ...$billingFields, 'notes' => $billingNotes ], $billing );

            // 2. the form shows what was saved, and saving it without changes changes nothing
            $saved = [ $this->rowWithoutTimestamp( $billing ), $this->rowWithoutTimestamp( $registration ) ];
            $browser->visit( $url );
            $this->assertFormShows( $browser, [ ...$registrationFields, ...$billingFields, 'billingNotes' => $billingNotes ] );
            $this->saveBilling( $browser, $customer );
            $this->assertSame( $saved, [
                $this->rowWithoutTimestamp( $billing->refresh() ), $this->rowWithoutTimestamp( $registration->refresh() )
            ] );

            // 3. clear all the text, change the dropdowns, and untick the box
            $dropdowns           = [ 'country' => 'FR' ];
            $billingDropdowns    = [
                'billingCountry'        => 'DE',
                'billingFrequency'      => CompanyBillingDetail::BILLING_FREQUENCY_ANNUALLY,
                'purchaseOrderRequired' => false,
                'invoiceMethod'         => CompanyBillingDetail::INVOICE_METHOD_EMAIL,
            ];
            $registrationChanges = [ ...array_fill_keys( array_keys( $registrationFields ), '' ), ...$dropdowns, 'jurisdiction' => 'Ireland & "North"' ];
            $billingChanges      = [ ...array_fill_keys( array_keys( $billingFields ), '' ), ...$billingDropdowns ];

            $browser->visit( $url );
            $this->fillForm( $browser, [ ...$registrationChanges, ...$billingChanges, 'billingNotes' => '' ] );
            $this->saveBilling( $browser, $customer );
            $this->assertRowMatches( $registrationChanges, $registration );
            $this->assertRowMatches( [ ...$billingChanges, 'notes' => '' ], $billing );

            // 4. nothing else has changed
            $this->assertSame( $before, $others() );
        } );
    }

    /**
     * The registered address can be copied to the billing address, and a refused form saves nothing.
     */
    public function testBillingCopyAddressAndValidation(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $rows   = fn(): array => [ $this->rows( CompanyBillingDetail::class ), $this->rows( CompanyRegisteredDetail::class ) ];
            $before = $rows();

            $browser->visit( route( 'customer@billing-registration', 2 ) );
            $this->fillForm( $browser, [
                'address1' => '1 Example St', 'address2' => 'Two', 'address3' => 'Three',
                'townCity' => 'Dublin', 'postcode' => 'D01', 'country' => 'IE',
            ] );
            $browser->click( '#copy-address' );
            $copied = [
                'billingAddress1' => '1 Example St', 'billingAddress2' => 'Two', 'billingAddress3' => 'Three',
                'billingTownCity' => 'Dublin', 'billingPostcode' => 'D01', 'billingCountry' => 'IE',
            ];
            $this->assertFormShows( $browser, $copied );

            $this->typeJurisdiction( $browser, "Côte d'Ivoire" );
            $this->fillForm( $browser, [ 'billingEmail' => 'not-an-email', 'billingTelephone' => 'phone', 'purchaseOrderRequired' => true ] );
            $browser->press( 'Save Changes' )
                ->waitForText( 'The billing email must be a valid email address' )
                ->assertSee( 'The billing telephone format is invalid' );
            $this->assertFormShows( $browser, [ ...$copied, 'jurisdiction' => "Côte d'Ivoire", 'billingEmail' => 'not-an-email', 'purchaseOrderRequired' => true ] );
            $this->assertSame( $before, $rows() );
        } );
    }

    /**
     * Dropdowns with nothing chosen stay that way. They must not take the value of their first option.
     */
    public function testNothingChosenIsKept(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $customer = Customer::findOrFail( 2 );
            CompanyRegisteredDetail::findOrFail( 3 )->update( [ 'jurisdiction' => 'Ireland' ] );

            $empty = [ 'MD5Support' => '', 'peeringpolicy' => '', 'irrdb' => '', 'nochours' => '' ];
            $customer->update( array_map( fn(): null => null, $empty ) );
            $browser->visit( route( 'customer@edit', $customer ) );
            $this->assertFormShows( $browser, $empty );

            $registration = [ 'jurisdiction' => '', 'country' => '' ];
            $billing      = [ 'billingCountry' => '', 'billingFrequency' => '', 'invoiceMethod' => '' ];
            $customer->companyRegisteredDetail->update( array_map( fn(): null => null, $registration ) );
            $customer->companyBillingDetail->update( array_map( fn(): null => null, $billing ) );
            $browser->visit( route( 'customer@billing-registration', $customer ) );
            $this->assertFormShows( $browser, [ ...$registration, ...$billing ] );
            $this->saveBilling( $browser, $customer );
            $this->assertRowMatches( $registration, $customer->companyRegisteredDetail );
            $this->assertRowMatches( $billing, $customer->companyBillingDetail );
        } );
    }

    /**
     * Deleting a customer needs two confirmations, and deletes only what belongs to it.
     */
    public function testDelete(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $customer = Customer::findOrFail( 2 );
            $counts   = fn(): array => [
                'interfaces' => VirtualInterface::where( 'custid', '!=', 2 )->count(),
                'contacts'   => Contact::where( 'custid', '!=', 2 )->count(),
                'users'      => User::where( 'custid', '!=', 2 )->count(),
                'filters'    => RouteServerFilter::where( 'customer_id', '!=', 2 )->count(),
            ];
            $others   = [ $this->rows( Customer::class, 2 ), $counts() ];
            $details  = [ $customer->companyBillingDetail, $customer->companyRegisteredDetail ];

            $browser->visit( route( 'customer@overview', $customer ) )
                ->visit( route( 'customer@delete-recap', $customer ) )
                ->assertSee( 'Delete Customer: HEAnet' )
                ->assertSee( '2 connection(s)' )
                ->click( '#delete-customer' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->click( '#notes-modal-btn-cancel' )
                ->waitUntilMissing( '#notes-modal' );
            $this->assertModelExists( $customer );

            $browser->click( '#delete-customer' );
            $this->waitForModal( $browser, '#notes-modal' );
            $browser->click( '#notes-modal-btn-confirm' )
                ->waitForLocation( route( 'customer@list' ) )
                ->waitForText( 'deleted.' );

            $this->assertModelMissing( $customer );
            $this->assertModelMissing( $details[ 0 ] );
            $this->assertModelMissing( $details[ 1 ] );
            $this->assertSame( 0, VirtualInterface::whereCustid( 2 )->count() );
            $this->assertSame( 0, Contact::whereCustid( 2 )->count() );
            $this->assertSame( 0, User::whereCustid( 2 )->count() );
            $this->assertSame( 0, RouteServerFilter::whereCustomerId( 2 )->count() );
            $this->assertSame( $others, [ $this->rows( Customer::class ), $counts() ] );
        } );
    }

    /**
     * Enter a jurisdiction which is not in the dropdown yet
     */
    private function typeJurisdiction( Browser $browser, string $jurisdiction ): void
    {
        $browser->scrollIntoView( '#jurisdiction + .ts-wrapper' )
            ->click( '#jurisdiction + .ts-wrapper .ts-control' )
            ->waitFor( '#jurisdiction + .ts-wrapper .dropdown-input' )
            ->type( '#jurisdiction + .ts-wrapper .dropdown-input', $jurisdiction )
            ->keys( '#jurisdiction + .ts-wrapper .dropdown-input', '{enter}' );
    }
    /**
     * Every tab opens when clicked, and by its own URL, and shows the customer's data.
     */
    public function testOverviewTabs(): void
    {
        $this->overrideEnv( [ 'IXP_RESELLER_ENABLED' => 'true' ] );
        $tabs = [ ...$this->createTabData(),
            'private-vlans'             => Vlan::findOrFail( 1 )->name,
            'users'                     => 'imcustadmin',
            'contacts'                  => 'Tab Contact',
            'logins'                    => 'imcustuser',
            'peers'                     => 'Potential Peers',
            'console-server-connections' => 'Tab console',
        ];

        $this->browseAs( 'travis', function( Browser $browser ) use ( $tabs ): void {
            $this->assertTabsOpen( $browser, route( 'customer@overview', 5 ), $tabs );
            $browser->click( '.card-header-tabs a[href="#cross-connects"]' )
                ->waitForTextIn( '#cross-connects', 'COLO-HISTORY' );
        } );
    }

    public function testDashboardTabs(): void
    {
        $this->overrideEnv( [ 'IXP_RESELLER_ENABLED' => 'true' ] );
        $tabs = $this->createTabData();
        $tabs[ 'details' ] = 'NOC Details';

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $tabs ): void {
            $this->assertTabsOpen( $browser, url( '/dashboard' ), $tabs );
            $browser->assertSourceMissing( 'COLO-HISTORY' ); // only for superusers
        } );
    }

    /**
     * Give customer 5 something to show on each tab.
     *
     * @return array<string, string> tab => text it shows, for the tabs that customers see too
     */
    private function createTabData(): array
    {
        $customer             = Customer::findOrFail( 5 );
        $customer->isReseller = true;
        $customer->save();

        $resold           = Customer::findOrFail( 2 );
        $resold->reseller = 5;
        $resold->save();

        $vlan          = Vlan::findOrFail( 1 );
        $vlan->private = true;
        $vlan->save();

        $note              = new CustomerNote;
        $note->customer_id = 5;
        $note->title       = 'Tab note';
        $note->note        = 'A note';
        $note->private     = false;
        $note->save();

        $contact         = new Contact;
        $contact->custid = 5;
        $contact->name   = 'Tab Contact';
        $contact->email  = 'contact@example.com';
        $contact->save();

        $console            = new ConsoleServerConnection;
        $console->custid    = 5;
        $console->description = 'Tab console';
        $console->port      = '1';
        $console->console_server_id = ConsoleServer::create( [
            'name' => 'cs1', 'hostname' => 'cs1.example.com', 'vendor_id' => 1, 'cabinet_id' => 1, 'active' => true,
        ] )->id;
        $console->save();

        $ppp = $this->port( $this->createPatchPanel(), 1 );
        $ppp->update( [ 'state' => PatchPanelPort::STATE_CONNECTED, 'customer_id' => 5, 'colo_circuit_ref' => 'COLO-CURRENT' ] );
        PatchPanelPortHistory::create( [
            'patch_panel_port_id' => $ppp->id,
            'cust_id'             => 5,
            'number'              => $ppp->number,
            'state'               => PatchPanelPort::STATE_CEASED,
            'colo_circuit_ref'    => 'COLO-HISTORY',
        ] );

        return [
            'overview'         => $customer->abbreviatedName,
            'details'          => 'Registration Details',
            'resold-customers' => $resold->name,
            'ports'            => 'Peering',
            'notes'            => 'Tab note',
            'cross-connects'   => 'COLO-CURRENT',
        ];
    }

    /**
     * @param array<string, string> $tabs tab => text it shows
     */
    private function assertTabsOpen( Browser $browser, string $url, array $tabs ): void
    {
        $open = "return [ ...document.querySelectorAll( '.card-header-tabs' )[ 0 ].closest( '.card' )"
            . ".querySelectorAll( ':scope > .card-body > .tab-content > .tab-pane.show' ) ].map( e => e.id );";

        $browser->visit( $url );
        $this->assertSame( [ 'overview' ], $browser->script( $open )[ 0 ] );

        foreach( $tabs as $tab => $text ) {
            $link = ".card-header-tabs a[href=\"#{$tab}\"]";

            $browser->click( $link )
                ->waitFor( "#{$tab}.show" )
                ->waitForTextIn( "#{$tab}", $text );
            $this->assertSame( [ $tab ], $browser->script( $open )[ 0 ], "Click on tab {$tab}" );
        }

        foreach( $tabs as $tab => $text ) {
            $browser->visit( "{$url}/{$tab}" );
            $this->assertSame( [ $tab ], $browser->script( $open )[ 0 ], "URL of tab {$tab}" );
            $browser->assertPresent( ".card-header-tabs a.active[href=\"#{$tab}\"]" )
                ->waitForTextIn( "#{$tab}", $text );
        }
    }


    private function saveCustomer( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Customer updated' );
    }

    private function saveBilling( Browser $browser, Customer $customer ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForLocation( route( 'customer@overview', [ 'cust' => $customer, 'tab' => 'details' ] ) );
    }

    public function testWelcomeEmail(): void
    {
        $customer = Customer::findOrFail( 5 );
        $customer->forceFill( [ 'name' => 'Seán\'s </textarea> & <b>Co</b>', 'nocemail' => 'noc@example.com' ] )->save();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $customer ): void {
            $customers = $this->rows( Customer::class );

            $browser->visit( '/admin/customer/welcome-email/5' );
            $this->assertFormShows( $browser, [ 'to' => 'noc@example.com', 'cc' => 'imagine-custadmin@example.com,imagine-custuser@example.com' ] );
            $this->assertStringContainsString( 'Member name:                    ' . $customer->name, $browser->inputValue( 'message' ) );

            // what was entered is kept if it is refused
            $values = [ 'to' => 'someone@example.com', 'cc' => 'not-an-email', 'bcc' => '', 'subject' => 'Hi & "welcome"', 'message' => "# Hello <b>there</b>\n\n</textarea> & more" ];
            $this->fillForm( $browser, $values );
            $browser->click( '.tab-link-preview-note' )
                ->waitForTextIn( '#preview h1', 'Hello <b>there</b>' )
                ->press( 'Send Email' )
                ->waitForText( 'One or more of the email addresses are invalid' );
            $this->assertFormShows( $browser, $values );
            $this->fillForm( $browser, [ 'to' => 'x', 'cc' => '' ] );
            $browser->press( 'Send Email' )
                ->waitForText( 'One or more of the email addresses are invalid' );
            $this->assertFormShows( $browser, [ ...$values, 'to' => 'x', 'cc' => '' ] );

            $this->fillForm( $browser, [ 'to' => 'someone@example.com', 'cc' => 'other@example.com' ] );
            $browser->press( 'Send Email' )
                ->waitForText( 'Welcome email sent.' )
                ->assertPathIs( '/admin/customer/overview/5' );
            $this->assertSame( $customers, $this->rows( Customer::class ) );
        } );
    }

    /**
     * A new customer's details can be filled in from PeeringDB.
     */
    public function testPopulateFromPeeringDb(): void
    {
        $network = [
            'name' => 'Example & Sons', 'asn' => 64496, 'website' => 'https://www.example.com/', 'irr_as_set' => 'AS-EXAMPLE', 'info_prefixes4' => 20, 'info_prefixes6' => 10,
            'policy_general' => 'Selective', 'poc_set' => [ [ 'role' => 'Sales', 'phone' => '1', 'email' => 'sales@example.com' ], [ 'role' => 'NOC', 'phone' => '+353 20 910 1234', 'email' => 'noc@example.com' ] ],
        ];
        $source = IrrdbConfig::firstOrFail();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $network, $source ): void {
            $this->fakeResponses( $browser, [
                'query-peeringdb/asn/64496' => [ 'net' => $network ],
                'query-peeringdb/asn/64497' => [ 'net' => [ ...$network, 'policy_general' => 'Open', 'irr_as_set' => "{$source->source}::AS-OTHER" ] ],
                'query-peeringdb/asn/64498' => [ 'net' => [ ...$network, 'irr_as_set' => 'NEWIRR::AS-NEW' ] ],
                'query-peeringdb/asn/64499' => [ 'error' => 'No network with AS64499 found in PeeringDB' ],
            ] );

            $browser->visit( '/admin/customer/create' );
            $populate = fn( int $asn ) => $browser->type( '#asn-search', (string)$asn )->click( '#btn-populate' );

            $populate( 64496 );
            $browser->waitUsing( 5, 100, fn(): bool => $browser->inputValue( 'name' ) === 'Example & Sons' )
                ->assertInputValue( 'abbreviatedName', 'Example & Sons' )
                ->assertInputValue( 'shortname', 'exampleson' )
                ->assertInputValue( 'corpwww', 'https://www.example.com/' )
                ->assertInputValue( 'autsys', '64496' )
                ->assertInputValue( 'datejoin', now()->format( 'Y-m-d' ) )
                ->assertInputValue( 'maxprefixes', '20' )
                ->assertInputValue( 'maxprefixesv6', '10' )
                ->assertInputValue( 'peeringmacro', 'AS-EXAMPLE' )
                ->assertInputValue( 'nocphone', '+353 20 910 1234' )
                ->assertInputValue( 'nocemail', 'noc@example.com' )
                ->assertInputValue( 'peeringemail', 'noc@example.com' )
                ->assertSelected( 'peeringpolicy', 'selective' );

            // with the name of its IRRDB source
            $populate( 64497 );
            $browser->waitUsing( 5, 100, fn(): bool => $browser->inputValue( 'peeringmacro' ) === 'AS-OTHER' )
                ->assertSelected( 'irrdb', (string)$source->id )
                ->assertSelected( 'peeringpolicy', 'open' );

            // a source that we do not have is added
            $populate( 64498 );
            $browser->waitUsing( 5, 100, fn(): bool => $browser->inputValue( 'peeringmacro' ) === 'AS-NEW' );
            $new = IrrdbConfig::whereSource( 'NEWIRR' )->sole();
            $browser->assertSelected( 'irrdb', (string)$new->id );

            $populate( 64499 );
            $browser->waitForTextIn( '#error-message', 'No network with AS64499 found in PeeringDB' );
        } );
    }

    /**
     * The tab for the peers is only there if a customer has them.
     */
    public function testOverviewWithoutPeers(): void
    {
        $url = fn( array $query = [] ): string => route( 'customer@overview', [ 'cust' => 2 ] + $query );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $url ): void {
            $browser->visit( $url() )
                ->waitUntil( "document.querySelector( '#peers .card' ) !== null" )
                ->assertVisible( '.peers-tab' );

            $this->fakeResponses( $browser, [ parse_url( route( 'customer@load-peers', [ 'cust' => 2 ] ), PHP_URL_PATH ) => [ 'success' => true, 'htmlFrag' => "\n" ] ] );
            $browser->visit( $url() )
                ->waitUntilMissing( '.peers-tab' );
        } );
    }

    /**
     * What a dropdown says if nothing is chosen is only in the field, and not in its search box or as something to choose.
     */
    public function testChooseAReseller(): void
    {
        $this->overrideEnv( [ 'IXP_RESELLER_ENABLED' => 'true' ] );
        Customer::query()->update( [ 'isReseller' => false ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $dropdown = '#reseller + .ts-wrapper';
            $open     = fn(): Browser => $browser->visit( '/admin/customer/create' )
                ->check( '#isResold' )
                ->waitFor( $dropdown )
                ->scrollIntoView( $dropdown )
                ->assertSeeIn( "{$dropdown} .ts-control", 'Choose a reseller' )
                ->click( "{$dropdown} .ts-control" )
                ->waitFor( "{$dropdown} .dropdown-input" )
                ->assertAttribute( "{$dropdown} .dropdown-input", 'placeholder', 'Search...' )
                ->assertDontSeeIn( "{$dropdown} .ts-dropdown", 'Choose a reseller' );

            $open()->assertSeeIn( "{$dropdown} .ts-dropdown", 'There is nothing to choose from' );

            Customer::whereId( 2 )->update( [ 'isReseller' => true ] );
            $open()->click( "{$dropdown} .option" )
                ->assertSelected( '#reseller', '2' )
                ->assertSeeIn( "{$dropdown} .ts-control", 'HEAnet' );
        } );
    }
}

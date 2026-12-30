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

use IXP\Models\{
    CompanyBillingDetail,
    Customer,
    User
};

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\{
    FillsForms,
    ModifiesEnv
};

/**
 * Test the forms on the details tab of a customer's own dashboard. CustomerControllerTest tests its other tabs.
 */
class DashboardControllerTest extends DuskTestCase
{
    use FillsForms;
    use ModifiesEnv;

    private const int CUSTOMER_ID = 5;

    private const array NOC = [
        'nocphone'    => '+353 1 555 0100',
        'noc24hphone' => '+353 1 555 0199',
        'nocemail'    => 'noc@example.com',
        'nochours'    => Customer::NOC_HOURS_24x7,
        'nocwww'      => 'https://www.example.com/noc?a=1&b=2',
    ];

    private const array BILLING = [
        'billingContactName' => 'Seán O\'Example & "Co" <b>Ltd</b>',
        'billingAddress1'    => '1 Example Street',
        'billingAddress2'    => 'Example Park',
        'billingAddress3'    => 'Unit 2',
        'billingTownCity'    => 'Dublin',
        'billingPostcode'    => 'D01 X000',
        'billingCountry'     => 'IE',
        'billingEmail'       => 'billing@example.com',
        'billingTelephone'   => '+353 1 555 0111',
        'invoiceEmail'       => 'invoices@example.com',
    ];

    public function testNocDetails(): void
    {
        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $customer = Customer::findOrFail( self::CUSTOMER_ID );
            $others   = $this->rows( Customer::class, self::CUSTOMER_ID );
            $billing  = $this->rows( CompanyBillingDetail::class );
            $before   = $this->rowWithoutTimestamp( $customer );
            $admin    = User::whereUsername( 'imcustadmin' )->firstOrFail()->id;

            $this->visitDetails( $browser );
            $this->fillForm( $browser, self::NOC );
            $this->saveNoc( $browser );
            $this->assertRowMatches( self::NOC, $customer );
            $row = $this->rowWithoutTimestamp( $customer );
            $this->assertEquals( [ ...$before, ...self::NOC, 'lastupdatedby' => $admin ], $row );

            // save it without changes
            $this->visitDetails( $browser );
            $this->assertFormShows( $browser, self::NOC );
            $this->saveNoc( $browser );
            $this->assertSame( $row, $this->rowWithoutTimestamp( $customer->refresh() ) );

            // change one, and clear the others
            $changed = [ 'nocphone' => '', 'noc24hphone' => '', 'nocemail' => '', 'nochours' => Customer::NOC_HOURS_8x5, 'nocwww' => '' ];
            $this->fillForm( $browser, $changed );
            $this->saveNoc( $browser );
            $this->assertFormShows( $browser, $changed );
            $this->assertRowMatches( $changed, $customer );

            $this->assertSame( $others, $this->rows( Customer::class, self::CUSTOMER_ID ) );
            $this->assertSame( $billing, $this->rows( CompanyBillingDetail::class ) );
        } );
    }

    public function testBillingDetails(): void
    {
        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $details   = Customer::findOrFail( self::CUSTOMER_ID )->companyBillingDetail;
            $others    = $this->rows( CompanyBillingDetail::class, $details->id );
            $customers = $this->rows( Customer::class );
            $before    = $this->rowWithoutTimestamp( $details );

            $this->visitDetails( $browser );
            $this->fillForm( $browser, self::BILLING );
            $this->saveBilling( $browser );
            $this->assertRowMatches( self::BILLING, $details );
            $row = $this->rowWithoutTimestamp( $details );
            $this->assertEquals( [ ...$before, ...self::BILLING ], $row );

            // save it without changes
            $this->visitDetails( $browser );
            $this->assertFormShows( $browser, self::BILLING );
            $this->saveBilling( $browser );
            $this->assertSame( $row, $this->rowWithoutTimestamp( $details->refresh() ) );

            // change one, and clear the others
            $changed = [ ...array_fill_keys( array_keys( self::BILLING ), '' ), 'billingCountry' => 'FR' ];
            $this->fillForm( $browser, $changed );
            $this->saveBilling( $browser );
            $this->assertFormShows( $browser, $changed );
            $this->assertRowMatches( $changed, $details );

            $this->assertSame( $others, $this->rows( CompanyBillingDetail::class, $details->id ) );
            $this->assertSame( $customers, $this->rows( Customer::class ) );
        } );
    }

    /**
     * The dashboard opens on another tab. A refused form has to show why, and what was entered.
     */
    public function testRefusedFormsCanBeCorrected(): void
    {
        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $customer = Customer::findOrFail( self::CUSTOMER_ID );
            $rows     = [ $this->rows( Customer::class ), $this->rows( CompanyBillingDetail::class ) ];

            foreach( [
                [ 'Update NOC Details', self::NOC, 'nocphone' ],
                [ 'Update Billing Details', self::BILLING, 'billingTelephone' ],
            ] as [ $button, $fields, $phone ] ) {
                $browser->visit( '/dashboard' )
                    ->click( 'a[href="#details"]' )
                    ->waitFor( '#details.show' );
                $this->fillForm( $browser, [ ...$fields, $phone => 'none' ] );
                $browser->waitForReload( fn( Browser $browser ) => $browser->press( $button ) )
                    ->waitForText( 'format is invalid. Allowed characters besides digits are' );
                $this->assertFormShows( $browser, [ ...$fields, $phone => 'none' ] );
                $this->assertSame( $rows, [ $this->rows( Customer::class ), $this->rows( CompanyBillingDetail::class ) ] );
            }

            $this->fillForm( $browser, [ 'billingTelephone' => self::BILLING[ 'billingTelephone' ] ] );
            $this->saveBilling( $browser );
            $this->assertRowMatches( self::BILLING, $customer->companyBillingDetail );
            $this->assertSame( $rows[ 0 ], $this->rows( Customer::class ) );
        } );
    }

    /**
     * Customer users can see the details, but not change them.
     */
    public function testCustomerUserCannotEdit(): void
    {
        Customer::findOrFail( self::CUSTOMER_ID )->forceFill( self::NOC )->save();

        $this->browseAs( 'imcustuser', function( Browser $browser ): void {
            $this->visitDetails( $browser );
            $this->assertFormShows( $browser, self::NOC );
            foreach( array_keys( [ ...self::NOC, ...self::BILLING ] ) as $field ) {
                $browser->assertPresent( "#details [name=\"{$field}\"]:disabled" );
            }
            $browser->assertMissing( '#details [type="submit"]' );
        } );
    }

    /**
     * The IXP has no billing details to keep for customers that are billed by their reseller.
     */
    public function testNoBillingDetailsIfBilledByReseller(): void
    {
        $this->overrideEnv( [ 'IXP_RESELLER_ENABLED' => 'true', 'IXP_RESELLER_RESOLD_BILLING' => 'true' ] );
        Customer::findOrFail( self::CUSTOMER_ID )->forceFill( [ 'reseller' => 1 ] )->save();

        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $this->visitDetails( $browser );
            $browser->assertVisible( '#noc [type="submit"]' )
                ->assertMissing( '#billing' )
                ->assertDontSee( 'Billing Details' )
                ->assertSourceMissing( 'billingContactName' );
        } );
    }

    private function visitDetails( Browser $browser ): void
    {
        $browser->visit( '/dashboard/details' )
            ->waitFor( '#details.show' );
    }

    private function saveNoc( Browser $browser ): void
    {
        $browser->waitForReload( fn( Browser $browser ) => $browser->press( 'Update NOC Details' ) )
            ->waitForText( 'NOC details updated' )
            ->waitFor( '#details.show' );
    }

    private function saveBilling( Browser $browser ): void
    {
        $browser->waitForReload( fn( Browser $browser ) => $browser->press( 'Update Billing Details' ) )
            ->waitForText( 'Billing details updated.' )
            ->waitFor( '#details.show' );
    }
}

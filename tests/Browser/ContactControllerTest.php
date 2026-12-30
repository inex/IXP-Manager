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

use IXP\Models\Contact;
use IXP\Models\ContactGroup;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;
use Laravel\Dusk\Browser;
use Throwable;

/**
 * Test Contact Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2025 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class ContactControllerTest extends DuskTestCase
{
    use FillsForms;

    /**
     * Contact tests, list (see defaults), add, edit with+without changes, delete (as SUPERADMIN)
     * test add, edit with+without changes, delete (as CUSTADMIN)
     *
     * @return void
     *
     * @throws Throwable
     */
    public function testAdd(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visit( '/contact/list' )
                ->assertSee( 'HEAnet CustAdmin' )
                ->assertSee( 'heanet-custadmin@example.com' );

            // 1.a test add incorrect
            $browser->visit( '/contact/create' )
                ->assertSee( 'Create Contact' )
                ->assertSee( 'Name' )
                ->assertSee( 'Position' )
                ->press( 'Create' )
                ->waitForLocation( '/contact/create' )
                ->assertSee( 'The name field is required.' )
                ->assertSee( 'The custid field is required.' );

            // 1.b test add correct
            $browser->type( 'name', 'Test Contact 1' )
                ->select( 'custid', 5 )
                ->type( 'position', 'Test Position' )
                ->type( 'email', 'test-contact1@example.com' )
                ->type( 'phone', '0209110000' )
                ->type( 'mobile', '0209120000' )
                ->type( 'notes', 'Test note' )
                ->press( 'Create' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact created' )
                ->assertSee( 'Test Contact 1' )
                ->assertSee( 'Test Position' )
                ->assertSee( 'test-contact1@example.com' );

            // get the contact:
            // @var Contact $c
            $c = Contact::whereName( 'Test Contact 1' )->first();

            // test the values:
            $this->assertEquals( 'Test Contact 1', $c->name );
            $this->assertEquals( 'Test Position', $c->position );
            $this->assertEquals( 'test-contact1@example.com', $c->email );
            $this->assertEquals( '0209110000', $c->phone );
            $this->assertEquals( '0209120000', $c->mobile );
            $this->assertEquals( 5, $c->custid );
            $this->assertEquals( 'Test note', $c->notes );


            // test that editing while not making any changes and saving changes nothing

            $browser->visit( '/contact/edit/' . $c->id )
                ->assertSee( 'Contacts / Edit Contact' )
                ->press( 'Save Changes' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact updated' )
                ->assertSee( 'Test Contact 1' )
                ->assertSee( 'Test Position' )
                ->assertSee( 'test-contact1@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 1', $c->name );
            $this->assertEquals( 'Test Position', $c->position );
            $this->assertEquals( 'test-contact1@example.com', $c->email );
            $this->assertEquals( '0209110000', $c->phone );
            $this->assertEquals( '0209120000', $c->mobile );
            $this->assertEquals( 5, $c->custid );
            $this->assertEquals( 'Test note', $c->notes );

            // now test that editing while making changes works
            $browser->visit( '/contact/edit/' . $c->id )
                ->assertSee( 'Contacts / Edit Contact' )
                ->type( 'name', 'Test Contact 2' )
                ->select( 'custid', 2 )
                ->type( 'position', 'Test Position2' )
                ->type( 'email', 'test-contact2@example.com' )
                ->type( 'phone', '0209110002' )
                ->type( 'mobile', '0209120002' )
                ->type( 'notes', 'Test note 2' )
                ->press( 'Save Changes' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact updated' )
                ->assertSee( 'Test Contact 2' )
                ->assertSee( 'Test Position2' )
                ->assertSee( 'test-contact2@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 2', $c->name );
            $this->assertEquals( 'Test Position2', $c->position );
            $this->assertEquals( 'test-contact2@example.com', $c->email );
            $this->assertEquals( '0209110002', $c->phone );
            $this->assertEquals( '0209120002', $c->mobile );
            $this->assertEquals( 2, $c->custid );
            $this->assertEquals( 'Test note 2', $c->notes );


            // test that editing while not making any changes and saving changes nothing
            // (this is a retest for, e.g. unchecked checkboxes)
            $browser->visit( '/contact/edit/' . $c->id )
                ->assertSee( 'Contacts / Edit Contact' )
                ->press( 'Save Changes' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact update' )
                ->assertSee( 'Test Contact 2' )
                ->assertSee( 'Test Position2' )
                ->assertSee( 'test-contact2@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 2', $c->name );
            $this->assertEquals( 'Test Position2', $c->position );
            $this->assertEquals( 'test-contact2@example.com', $c->email );
            $this->assertEquals( '0209110002', $c->phone );
            $this->assertEquals( '0209120002', $c->mobile );
            $this->assertEquals( 2, $c->custid );
            $this->assertEquals( 'Test note 2', $c->notes );

            // delete this contact
            $browser->press( '#e2f-list-delete-' . $c->id )
                ->waitForText( 'Do you really want to delete this contact?' )
                ->press( 'Delete' )
                ->waitForLocation( '/contact/list' )
                ->assertDontSee( 'Test Contact 2' )
                ->assertDontSee( 'Test Position2' )
                ->assertDontSee( 'test-contact2@example.com' );

            $this->assertTrue( Contact::whereName( 'Test Contact 2' )->doesntExist() );
        } );


        $this->browse( function( Browser $browser ) {

            $browser->visit( '/admin/customer/overview/5/contacts' )
                ->waitForText( 'Imagine CustAdmin' )
                ->assertSee( 'imagine-custadmin@example.com' )
                ->press( '#contacts-add-btn' )
                ->waitForText( 'Create Contact' )
                ->assertSee( 'Name' )
                ->assertSee( 'Position' )
                ->assertSelected( 'custid', 5 );


            // 1. test add :
            $browser->type( 'name', 'Test Contact 1' )
                ->select( 'custid', 5 )
                ->type( 'position', 'Test Position' )
                ->type( 'email', 'test-contact1@example.com' )
                ->type( 'phone', '0209110000' )
                ->type( 'mobile', '0209120000' )
                ->type( 'notes', 'Test note' )
                ->press( 'Create' );

            $browser->waitForLocation( '/admin/customer/overview/5/contacts' )
                ->assertSee( 'Contact created' )
                ->assertSee( 'Test Contact 1' )
                ->assertSee( '0209110000 / 0209120000' )
                ->assertSee( 'test-contact1@example.com' );
            // get the contact:
            $c = Contact::whereName( 'Test Contact 1' )->first();
            // test the values:
            $this->assertEquals( 'Test Contact 1', $c->name );
            $this->assertEquals( 'Test Position', $c->position );
            $this->assertEquals( 'test-contact1@example.com', $c->email );
            $this->assertEquals( '0209110000', $c->phone );
            $this->assertEquals( '0209120000', $c->mobile );
            $this->assertEquals( 5, $c->custid );
            $this->assertEquals( 'Test note', $c->notes );


            // test that editing while not making any changes and saving changes nothing

            $browser->press( '#cont-list-edit-' . $c->id )
                ->waitForLocation( '/contact/edit/' . $c->id )
                ->press( 'Save Changes' )
                ->waitForLocation( '/admin/customer/overview/5/contacts' );


            // delete this contact
            $browser->press( '#btn-delete-' . $c->id )
                ->waitForText( 'Delete Contact' )
                ->press( 'Delete' )
                ->waitForLocation( '/admin/customer/overview/5/contacts' )
                ->assertSee( 'Contact deleted' )
                ->assertDontSee( 'Test Contact 1' )
                ->assertDontSee( 'Test Position' )
                ->assertDontSee( 'test-contact1@example.com' );

            $this->assertTrue( Contact::whereName( 'Test Contact 1' )->doesntExist() );

            $browser->visit( '/logout' )
                ->waitForLocation( '/login' );
        } );
    }

    /**
     * A Dusk test example.
     *
     * @return void
     *
     * @throws
     */
    public function testAddCustAdmin(): void
    {

        $this->browse( function( Browser $browser ) {
            $browser->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'imcustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' )
                ->visit( '/contact/list' )
                ->assertSee( 'Your Contacts' )
                ->assertSee( 'Imagine CustAdmin' )
                ->assertSee( 'imagine-custadmin@example.com' );

            $browser->visit( '/contact/create' )
                ->assertSee( 'Create Contact' )
                ->assertSee( 'Name' )
                ->assertSee( 'Position' );


            // 1. test add :
            $browser->type( 'name', 'Test Contact 1' )
                ->type( 'position', 'Test Position' )
                ->type( 'email', 'test-contact1@example.com' )
                ->type( 'phone', '0209110000' )
                ->type( 'mobile', '0209120000' )
                ->press( 'Create' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact created' )
                ->assertSee( 'Test Contact 1' )
                ->assertSee( 'Test Position' )
                ->assertSee( 'test-contact1@example.com' );

            // get the contact:
            $c = Contact::whereName( 'Test Contact 1' )->first();

            // test the values:
            $this->assertEquals( 'Test Contact 1', $c->name );
            $this->assertEquals( 'Test Position', $c->position );
            $this->assertEquals( 'test-contact1@example.com', $c->email );
            $this->assertEquals( '0209110000', $c->phone );
            $this->assertEquals( '0209120000', $c->mobile );
            $this->assertEquals( 5, $c->custid );

            // test that editing while not making any changes and saving changes nothing

            $browser->visit( '/contact/edit/' . $c->id )
                ->waitForLocation( '/contact/edit/' . $c->id )
                ->press( 'Save Changes' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact updated' )
                ->assertSee( 'Test Contact 1' )
                ->assertSee( 'Test Position' )
                ->assertSee( 'test-contact1@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 1', $c->name );
            $this->assertEquals( 'Test Position', $c->position );
            $this->assertEquals( 'test-contact1@example.com', $c->email );
            $this->assertEquals( '0209110000', $c->phone );
            $this->assertEquals( '0209120000', $c->mobile );
            $this->assertEquals( 5, $c->custid );

            // now test that editing while making changes works
            $browser->visit( '/contact/edit/' . $c->id )
                ->waitForLocation( '/contact/edit/' . $c->id )
                ->type( 'name', 'Test Contact 2' )
                ->type( 'position', 'Test Position2' )
                ->type( 'email', 'test-contact2@example.com' )
                ->type( 'phone', '0209110002' )
                ->type( 'mobile', '0209120002' )
                ->click( '.btn-primary' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact updated' )
                ->assertSee( 'Test Contact 2' )
                ->assertSee( 'Test Position2' )
                ->assertSee( 'test-contact2@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 2', $c->name );
            $this->assertEquals( 'Test Position2', $c->position );
            $this->assertEquals( 'test-contact2@example.com', $c->email );
            $this->assertEquals( '0209110002', $c->phone );
            $this->assertEquals( '0209120002', $c->mobile );
            $this->assertEquals( 5, $c->custid );


            // test that editing while not making any changes and saving changes nothing
            // (this is a retest for, e.g. unchecked checkboxes)
            $browser->visit( '/contact/edit/' . $c->id )
                ->waitForLocation( '/contact/edit/' . $c->id )
                ->click( '.btn-primary' )
                ->waitForLocation( '/contact/list' )
                ->assertSee( 'Contact updated' )
                ->assertSee( 'Test Contact 2' )
                ->assertSee( 'Test Position2' )
                ->assertSee( 'test-contact2@example.com' );

            // test the values:
            $c->refresh();
            $this->assertEquals( 'Test Contact 2', $c->name );
            $this->assertEquals( 'Test Position2', $c->position );
            $this->assertEquals( 'test-contact2@example.com', $c->email );
            $this->assertEquals( '0209110002', $c->phone );
            $this->assertEquals( '0209120002', $c->mobile );
            $this->assertEquals( 5, $c->custid );

            // delete this contact
            $browser->press( '#e2f-list-delete-' . $c->id )
                ->waitForText( 'Do you really want to delete this contact?' )
                ->press( 'Delete' )
                ->waitForLocation( '/contact/list' )
                ->assertDontSee( 'Test Contact 2' )
                ->assertDontSee( 'Test Position2' )
                ->assertDontSee( 'test-contact2@example.com' );

            $this->assertTrue( Contact::whereName( 'Test Contact 2' )->doesntExist() );

            $browser->visit( '/logout' )
                ->waitForLocation( '/login' );

        } );
    }

    public function testRolesAndGroups(): void
    {
        $tea  = $this->configureGroups();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $tea ): void {
            $contact = Contact::findOrFail( 2 );
            $contact->forceFill( [ 'phone' => null, 'mobile' => null, 'notes' => null ] )->save(); // the form stores null if empty
            $row     = $this->rowWithoutTimestamp( $contact );

            // tick some
            $this->edit( $browser, $contact );
            $this->assertTicked( $browser, [] );
            $browser->check( '#role_1' )->check( '#role_3' )->check( "#role_{$tea->id}" );
            $this->save( $browser );
            $this->assertGroups( [ 1, 3, $tea->id ], $contact );

            // save it without changes
            $this->edit( $browser, $contact );
            $this->assertTicked( $browser, [ 1, 3, $tea->id ] );
            $this->save( $browser );
            $this->assertGroups( [ 1, 3, $tea->id ], $contact );

            // untick them all, which is kept if something else is refused
            $this->edit( $browser, $contact );
            $browser->uncheck( '#role_1' )->uncheck( '#role_3' )->uncheck( "#role_{$tea->id}" )
                ->type( 'email', 'not-an-email' )
                ->press( 'Save Changes' )
                ->waitForText( 'The email must be a valid email address.' );
            $this->assertTicked( $browser, [] );
            $this->assertGroups( [ 1, 3, $tea->id ], $contact );
            $browser->type( 'email', $contact->email );
            $this->save( $browser );
            $this->assertGroups( [], $contact );

            // nothing else about the contact changed, but for who updated it
            $this->assertSame( [ ...$row, 'lastupdatedby' => 1 ], $this->rowWithoutTimestamp( $contact->refresh() ) );
        } );
    }

    public function testCustomerAdminsOnlySeeRoles(): void
    {
        $tea = $this->configureGroups();
        $contact = Contact::findOrFail( 2 );
        $contact->contactGroupsAll()->sync( [ 1, $tea->id ] );

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $tea, $contact ): void {
            $this->edit( $browser, $contact );
            $browser->assertMissing( "#role_{$tea->id}" );
            $this->assertTicked( $browser, [ 1 ] );
            $browser->uncheck( '#role_1' )->check( '#role_2' );
            $this->save( $browser );
            $this->assertGroups( [ 2, $tea->id ], $contact );
        } );
    }

    public function testCancelReturnsToTheCustomer(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            foreach( [ '#cont-list-edit-2', '#contacts-add-btn' ] as $button ) {
                $browser->visit( '/admin/customer/overview/5/contacts' )
                    ->waitFor( $button )
                    ->click( $button )
                    ->waitForText( 'Cancel' )
                    ->clickLink( 'Cancel' )
                    ->waitForLocation( '/admin/customer/overview/5/contacts' );
            }
        } );
    }

    private function configureGroups(): ContactGroup
    {
        $this->overrideServerConfig( [ 'contact_group.types' => [ 'ROLE' => 'Role', 'LIKES' => 'Likes' ] ] );
        return ContactGroup::create( [ 'name' => 'Tea', 'description' => 'Tea', 'type' => 'LIKES', 'active' => true, 'limited_to' => 0 ] );
    }

    private function edit( Browser $browser, Contact $contact ): void
    {
        $browser->visit( "/contact/edit/{$contact->id}" );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Contact updated.' );
    }

    private function assertTicked( Browser $browser, array $groups ): void
    {
        $this->assertSame( $groups, $browser->script( "return Array.from( document.querySelectorAll( 'input[name=\"roles[]\"]:checked' ), e => Number( e.value ) );" )[ 0 ] );
    }

    private function assertGroups( array $groups, Contact $contact ): void
    {
        $this->assertSame( $groups, $contact->contactGroupsAll()->pluck( 'contact_group.id' )->sort()->values()->all() );
    }
}

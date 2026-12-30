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

use IXP\Models\Contact;
use IXP\Models\ContactGroup;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

class ContactGroupControllerTest extends DuskTestCase
{
    use FillsForms;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->overrideServerConfig( [ 'contact_group.types' => [ 'ROLE' => 'Role', 'LIKES' => 'Things <they> "like"' ] ] );
    }

    public function testAddEditAndDelete(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $others = $this->rows( ContactGroup::class );
            $values = [ 'type' => 'LIKES', 'name' => 'Tea & <b>cake</b>', 'description' => 'Seán\'s "favourite" <i>things</i>', 'active' => true, 'limited_to' => '3' ];

            // refused: what was entered is kept
            $browser->visit( '/admin/contact-group/create' );
            $this->assertFormShows( $browser, [ 'type' => '', 'name' => '', 'description' => '', 'active' => true, 'limited_to' => '0' ] );
            $this->fillForm( $browser, [ ...$values, 'name' => 'Billing', 'active' => false ] );
            $browser->press( 'Create' )
                ->waitForText( 'The name has already been taken.' );
            $this->assertFormShows( $browser, [ ...$values, 'name' => 'Billing', 'active' => false ] );
            $this->assertSame( $others, $this->rows( ContactGroup::class ) );

            $this->fillForm( $browser, $values );
            $browser->press( 'Create' )
                ->waitForText( 'Contact Group created.' )
                ->assertSee( 'Tea & <b>cake</b>' )
                ->assertSee( 'Things <they> "like"' );
            $group = ContactGroup::orderByDesc( 'id' )->firstOrFail();
            $this->assertRowMatches( $values, $group );

            // save it without changes, when active and when not
            foreach( [ $values, [ 'type' => 'ROLE', 'name' => 'Coffee', 'description' => 'Other', 'active' => false, 'limited_to' => '0' ] ] as $expected ) {
                $this->edit( $browser, $group );
                $this->fillForm( $browser, $expected );
                $this->save( $browser );
                $this->assertRowMatches( $expected, $group );
                $row = $this->rowWithoutTimestamp( $group );

                $this->edit( $browser, $group );
                $this->assertFormShows( $browser, $expected );
                $this->save( $browser );
                $this->assertSame( $row, $this->rowWithoutTimestamp( $group->refresh() ) );
            }

            $this->edit( $browser, $group );
            $this->fillForm( $browser, [ 'active' => true ] );
            $this->save( $browser );
            $this->assertEquals( [ ...$row, 'active' => 1 ], $this->rowWithoutTimestamp( $group->refresh() ) );

            // not while it has contacts
            Contact::findOrFail( 2 )->contactGroupsAll()->attach( $group->id );
            $this->deleteGroup( $browser, $group, 'You cannot delete this contact group as there are 1 contacts associated with it.' );
            $this->assertTrue( $group->exists() );
            Contact::findOrFail( 2 )->contactGroupsAll()->detach( $group->id );
            $this->deleteGroup( $browser, $group, 'Contact Group deleted.' );

            $this->assertSame( $others, $this->rows( ContactGroup::class ) );
        } );
    }

    private function edit( Browser $browser, ContactGroup $group ): void
    {
        $browser->visit( "/admin/contact-group/edit/{$group->id}" );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Contact Group updated.' );
    }

    private function deleteGroup( Browser $browser, ContactGroup $group, string $message ): void
    {
        $browser->visit( '/admin/contact-group/list' )
            ->waitFor( '#table-list_wrapper' )
            ->click( "#d2f-list-delete-{$group->id}" );
        $this->waitForModal( $browser, '.bootbox' );
        $browser->press( 'Delete' )
            ->waitForText( $message );
    }
}

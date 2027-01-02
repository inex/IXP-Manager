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

namespace Tests\Http\Controllers\Contact;

use IXP\Models\Contact;
use IXP\Models\ContactGroup;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    /** Imagine CustAdmin, of the customer of imcustadmin */
    private const int CONTACT_ID = 2;

    private ContactGroup $likes;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        config()->set( 'contact_group.types', [ 'ROLE' => 'Role', 'LIKES' => 'Likes' ] );
        $this->likes = $this->group( 'Tea', 'LIKES' );
    }

    /**
     * Customer admins only see the roles, and nobody sees groups that are inactive or whose type is no longer configured.
     */
    public function testOnlyChangesTheGroupsThatAreOnTheForm(): void
    {
        $inactive = $this->group( 'Old', 'ROLE', false );
        $removed  = $this->group( 'Removed', 'REMOVED' );
        $all      = [ 1, 2, $this->likes->id, $inactive->id, $removed->id ];

        foreach( [
            'imcustadmin' => [ $this->likes->id, $inactive->id, $removed->id ],
            'travis'      => [ $inactive->id, $removed->id ],
        ] as $username => $kept ) {
            $this->contact()->contactGroupsAll()->sync( $all );
            $this->actingAs( $this->getSuperUser( $username ) );

            $this->save( [ 'roles' => [ '2', '3' ] ] )->assertSessionHasNoErrors();
            $this->assertGroups( [ 2, 3, ...$kept ], $username );

            $this->save( [] );
            $this->assertGroups( $kept, $username );
        }
    }

    public function testCustomerAdminsCanOnlyAddRoles(): void
    {
        $this->actingAs( $this->getCustAdminUser() );
        $this->save( [ 'roles' => [ '1', (string)$this->likes->id ] ] );
        $this->assertGroups( [ 1 ], 'imcustadmin' );
    }

    public function testGroupsAreKeptIfRolesAreNotConfigured(): void
    {
        $this->contact()->contactGroupsAll()->sync( [ 1, $this->likes->id ] );
        $this->actingAs( $this->getSuperUser() );

        // the other groups can still be used
        config()->set( 'contact_group.types', [ 'LIKES' => 'Likes' ] );
        $this->get( route( 'contact@edit', self::CONTACT_ID ) )->assertOk()->assertSee( 'Tea' )->assertDontSee( 'Billing' );
        $this->save( [] );
        $this->assertGroups( [ 1 ], 'no roles' );

        config()->offsetUnset( 'contact_group' );
        $this->contact()->contactGroupsAll()->sync( [ 1, $this->likes->id ] );
        $this->save( [] );
        $this->assertGroups( [ 1, $this->likes->id ], 'not configured' );
    }

    public function testPagesWorkWithoutAnyActiveRoles(): void
    {
        $this->actingAs( $this->getSuperUser() );
        foreach( [ fn() => ContactGroup::query()->update( [ 'active' => false ] ), fn() => ContactGroup::query()->delete() ] as $change ) {
            $change();
            $this->get( route( 'contact@list' ) )->assertOk();
            $this->get( route( 'contact@create' ) )->assertOk();
            $this->get( route( 'contact@edit', self::CONTACT_ID ) )->assertOk();
        }
    }

    public function testLimitedGroup(): void
    {
        $limited = $this->group( 'One only', 'ROLE', true, 1 );
        Contact::findOrFail( 3 )->contactGroupsAll()->attach( $limited->id );
        $this->contact()->contactGroupsAll()->sync( [ 1 ] );

        $this->actingAs( $this->getSuperUser() );
        $this->save( [ 'name' => 'Changed', 'roles' => [ '2', (string)$limited->id ] ] )->assertRedirectToRoute( 'contact@edit', self::CONTACT_ID );
        $this->get( route( 'contact@edit', self::CONTACT_ID ) )->assertSee( 'One only has a limited membership and is full.' );
        $this->assertGroups( [ 1 ], 'nothing changes' );
        $this->assertSame( 'Imagine CustAdmin', $this->contact()->name );

        $this->post( route( 'contact@store' ), [ 'name' => 'New', 'custid' => '5', 'roles' => [ (string)$limited->id ] ] )->assertRedirectToRoute( 'contact@create' );
        $this->assertFalse( Contact::whereName( 'New' )->exists() );

        // each customer has its own limit
        $this->post( route( 'contact@store' ), [ 'name' => 'New', 'custid' => '2', 'roles' => [ (string)$limited->id ] ] )->assertRedirectToRoute( 'contact@list' );
        $this->assertSame( [ $limited->id ], Contact::whereName( 'New' )->firstOrFail()->contactGroupsAll()->pluck( 'contact_group.id' )->all() );
    }

    public function testUpdateKeepsWhoCreatedIt(): void
    {
        $this->contact()->forceFill( [ 'creator' => 'someone' ] )->save();
        $this->actingAs( $user = $this->getSuperUser() );
        $this->save( [] );
        $this->assertSame( [ 'someone', $user->id ], [ $this->contact()->creator, $this->contact()->lastupdatedby ] );
    }

    public function testPositionThatIsTooLongIsRefused(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $this->save( [ 'position' => str_repeat( 'x', 51 ) ] )->assertSessionHasErrors( 'position' );
        $this->save( [ 'position' => str_repeat( 'x', 50 ) ] )->assertSessionHasNoErrors();
        $this->assertSame( str_repeat( 'x', 50 ), $this->contact()->position );
    }

    private function save( array $fields ): \Illuminate\Testing\TestResponse
    {
        return $this->put( route( 'contact@update', self::CONTACT_ID ), [ 'name' => 'Imagine CustAdmin', 'custid' => '5', ...$fields ] );
    }

    private function contact(): Contact
    {
        return Contact::findOrFail( self::CONTACT_ID );
    }

    private function group( string $name, string $type, bool $active = true, int $limit = 0 ): ContactGroup
    {
        return ContactGroup::create( [ 'name' => $name, 'description' => $name, 'type' => $type, 'active' => $active, 'limited_to' => $limit ] );
    }

    private function assertGroups( array $groups, string $message ): void
    {
        sort( $groups );
        $this->assertSame( $groups, $this->contact()->contactGroupsAll()->pluck( 'contact_group.id' )->sort()->values()->all(), $message );
    }
}

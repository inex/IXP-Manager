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

namespace Tests\Http\Controllers\Customer;

use IXP\Models\Customer;
use IXP\Models\CustomerTag;
use Tests\TestCase;

class CustomerTagControllerTest extends TestCase
{
    /**
     * Only a-z, 0-9 and dashes are kept, so different entries can become the same tag, or nothing.
     */
    public function testTagsAreCheckedAsTheyAreStored(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $tag   = CustomerTag::create( [ 'tag' => 'gold1', 'display_as' => 'Gold' ] );
        $count = CustomerTag::count();

        foreach( [ 'gold1', 'Gold_1', '  GOLD 1 ', '!!!', 'é' ] as $entered ) {
            $this->post( route( 'customer-tag@store' ), [ 'tag' => $entered, 'display_as' => 'x' ] )->assertSessionHasErrors( 'tag' );
            $this->put( route( 'customer-tag@update', 1 ), [ 'tag' => $entered, 'display_as' => 'x' ] )->assertSessionHasErrors( 'tag' );
        }
        $this->assertSame( $count, CustomerTag::count() );
        $this->assertSame( 'test-tag1', CustomerTag::findOrFail( 1 )->tag );

        // its own tag is not a duplicate
        $this->put( route( 'customer-tag@update', $tag->id ), [ 'tag' => 'GOLD_1', 'display_as' => 'Golden' ] )->assertSessionHasNoErrors();
        $this->assertSame( [ 'gold1', 'Golden' ], [ $tag->refresh()->tag, $tag->display_as ] );
    }

    public function testOnlyLinksTagsThatExist(): void
    {
        $customer = Customer::findOrFail( 5 );
        $customer->tags()->sync( [ 1 ] );

        $this->actingAs( $this->getSuperUser() )
            ->post( route( 'customer-tag@link', $customer ), [ 'tags' => [ '2', '999' ] ] )
            ->assertSessionHasErrors( 'tags.1' );
        $this->get( route( 'customer-tag@link-customer', $customer ) )->assertOk()->assertSee( 'One of the tags no longer exists.' );
        $this->assertSame( [ 1 ], $customer->tags()->pluck( 'cust_tag.id' )->all() );
    }

    public function testOnlySuperusersCanLinkTags(): void
    {
        $customer = Customer::findOrFail( 5 );
        $customer->tags()->detach();
        foreach( [ $this->getCustUser(), $this->getCustAdminUser() ] as $user ) {
            $this->actingAs( $user )->post( route( 'customer-tag@link', $customer ), [ 'tags' => [ '1' ] ] )->assertRedirect( '' );
            $this->assertSame( 0, $customer->tags()->count() );
        }
    }

    /**
     * The customer list remembers its tag in the session, but another user can delete the tag.
     */
    public function testCustomerListIfItsTagWasDeleted(): void
    {
        $tag = CustomerTag::create( [ 'tag' => 'gold', 'display_as' => 'Gold' ] );
        Customer::findOrFail( 5 )->tags()->sync( [ $tag->id ] );

        $this->actingAs( $this->getSuperUser() );
        $this->get( route( 'customer@list', [ 'tag' => $tag->id ] ) )->assertOk()->assertSee( 'Tag: Gold' )->assertDontSee( 'PCH DNS</a>', false );
        $this->get( route( 'customer@list' ) )->assertOk()->assertSee( 'Tag: Gold' );

        Customer::findOrFail( 5 )->tags()->detach();
        $tag->delete();
        $this->get( route( 'customer@list' ) )->assertOk()->assertSee( 'Limit to tag...' )->assertViewHas( 'tag', false );
        $this->assertFalse( session()->has( 'cust-list-tag' ) );
    }

    public function testOverviewOffersToAddOrEditTags(): void
    {
        $customer = Customer::findOrFail( 5 );
        $customer->tags()->detach();
        $this->actingAs( $this->getSuperUser() );

        $this->get( route( 'customer@overview', $customer ) )->assertSee( 'Add tags...' )->assertDontSee( 'Edit tags...' );
        $customer->tags()->sync( [ 1 ] );
        $this->get( route( 'customer@overview', $customer ) )->assertSee( 'Edit tags...' )->assertDontSee( 'Add tags...' );
    }
}

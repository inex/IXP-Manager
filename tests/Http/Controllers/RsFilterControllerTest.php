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

use IXP\Models\RouteServerFilter;
use IXP\Models\User;
use IXP\Models\VlanInterface;
use IXP\Policies\CustomerPolicy;
use IXP\Policies\RouteServerFilterPolicy;
use Tests\Policies\RouteServerFilterPolicyTest;
use Tests\TestCase;
use Tests\Trait\ModifiesEnv;

class RsFilterControllerTest extends TestCase
{
    use ModifiesEnv;

    #[\Override]
    public function setUp(): void
    {
        $this->overrideEnv(["IXP_FE_FRONTEND_DISABLED_RS_FILTERS" => false]);
        parent::setUp();
    }

    public function testPolicyListCustomersSuperUserAllowed()
    {
        // hits policy
        $this
            ->actingAs( $this->getSuperUser() )
            ->get( 'admin/rs-filters/list-customers' )
            ->assertStatus( 200 )
            ->assertSee( "Route Server Filtering :: Customers with Filters" );
    }

    public function testPolicyListCustomers()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'checkListCustomers' )->times(2)->andReturn( false );
        });

        // Disable middleware to check the policy now
        $this->withoutMiddleware();

        $this->actingAs( $this->getCustAdminUser() )
            ->get( 'admin/rs-filters/list-customers' )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $this->actingAs( $this->getCustUser() )
            ->get( 'admin/rs-filters/list-customers' )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyListForCustomer()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'listRsFilters' )->once()->andReturn( false );
        });

        $this->actingAs( $user = $this->getCustUser() )
            ->get( 'rs-filtering/' . $user->customer->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyRevert()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'revertRsFilters' )->once()->andReturn( false );
        });

        // Can create RsFilter for own customer
        $this->actingAs( $user = $this->getCustAdminUser() )
            ->post( 'rs-filter/revert/' . $user->customer->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyCommit()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'commitRsFilters' )->once()->andReturn( false );
        });

        // Can create RsFilter for own customer
        $this->actingAs( $user = $this->getCustAdminUser() )
            ->post( 'rs-filter/commit/' . $user->customer->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyCreate()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'createRsFilter' )->once()->andReturn( false );
        });

        $this->actingAs( $user = $this->getCustUser() )
            ->get(  'rs-filter/create/' . $user->customer->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyStore()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'createRsFilter' )->once()->andReturn( false );
        });

        // Can create RsFilter for own customer
        $this->actingAs( $user = $this->getCustAdminUser() )
            ->post( 'rs-filter/store', [
                'peer_id' => "0",
                'vlan_id' => "0",
                "protocol" => "",
                "advertised_prefix_val" => "",
                "action_advertise" => "AS_IS",
                "received_prefix_val" => "",
                "action_receive" => "AS_IS",
                "custid" => $user->custid,
            ] )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );
    }

    public function testPolicyEdit()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'update' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->get( 'rs-filter/edit/' . $rsf->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    public function testPolicyUpdate()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'update' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->put( 'rs-filter/update/' . $rsf->id , [
                'peer_id' => "0",
                'vlan_id' => "0",
                "protocol" => "",
                "advertised_prefix_val" => "",
                "action_advertise" => "AS_IS",
                "received_prefix_val" => "",
                "action_receive" => "AS_IS",
                "custid" => $user->custid,
            ])
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    public function testPolicyView()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'view' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->get( 'rs-filter/view/' . $rsf->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    public function testPolicyToggleEnable()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'toggleEnable' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->post( 'rs-filter/toggle-enable/' . $rsf->id, [
                'enable' => 1,
            ] )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    public function testPolicyChangeOrder()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function ( $mock ) {
            $mock->expects( 'changeOrder' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->order_by = 0;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->post( 'rs-filter/change-order/' . $rsf->id, [
                'up' => 1,
            ] )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    public function testPolicyDelete()
    {
        // We unit test policy logic already - just check that the correct policy / method is used for authorization
        $this->partialMock( RouteServerFilterPolicy::class, function( $mock ) {
            $mock->expects( 'delete' )->once()->andReturn( false );
        });
        $user = $this->getCustAdminUser();

        $rsf = new RouteServerFilter();
        $rsf->customer_id = $user->custid;
        $rsf->order_by = 0;
        $rsf->save();

        // Can create RsFilter for own customer
        $this->actingAs( $user )
            ->delete( 'rs-filter/delete/' . $rsf->id )
            ->assertStatus( 403 )
            ->assertSee( "This action is unauthorized" );

        $rsf->delete();
    }

    /**
     * "All" has to be chosen: it is not the same as saying nothing.
     */
    public function testNeverAppliesToMoreThanWasChosen(): void
    {
        $this->actingAs( $user = $this->getCustAdminUser() );
        $rsf  = $this->createFilter( $user->custid );
        $was  = $rsf->getAttributes();
        $form = [ 'custid' => $user->custid, 'peer_id' => '3', 'vlan_id' => '0', 'protocol' => '4', 'action_advertise' => 'NO_ADVERTISE', 'action_receive' => 'AS_IS',
            'advertised_prefix' => '192.0.2.0/24', 'received_prefix' => '198.51.100.0/24' ];

        foreach( [ 'peer_id', 'vlan_id', 'advertised_prefix', 'received_prefix' ] as $field ) {
            foreach( [ array_diff_key( $form, [ $field => true ] ), [ ...$form, $field => '' ] ] as $incomplete ) {
                $this->post( route( 'rs-filter@store' ), $incomplete )->assertSessionHasErrors( $field );
                $this->put( route( 'rs-filter@update', $rsf ), $incomplete )->assertSessionHasErrors( $field );
            }
        }

        // and doesn't choose it for them when the form is shown again
        foreach( [ route( 'rs-filter@create', $user->custid ), route( 'rs-filter@edit', $rsf ) ] as $url ) {
            $this->from( $url )->put( route( 'rs-filter@update', $rsf ), [ ...$form, 'peer_id' => '', 'vlan_id' => '' ] )->assertRedirect( $url );
            $page = $this->get( $url )->assertOk()->getContent();
            foreach( [ 'Peer', 'Lan' ] as $name ) {
                $this->assertMatchesRegularExpression( '/<option value="" disabled="disabled" selected="selected">Choose a ' . $name . '</', $page );
            }
        }

        $this->assertSame( $was, $rsf->refresh()->getAttributes() );
        $this->assertSame( 1, RouteServerFilter::whereCustomerId( $user->custid )->count() );
    }

    /**
     * A prefix is only of one protocol, and those received depend on the peer. The form disables what doesn't apply, so it isn't sent.
     */
    public function testPrefixesThatDoNotApplyAreRemoved(): void
    {
        $this->actingAs( $user = $this->getCustAdminUser() );
        $form = [ 'vlan_id' => '0', 'action_advertise' => 'NO_ADVERTISE', 'action_receive' => 'AS_IS' ];

        $rsf = $this->createFilter( $user->custid );
        $this->put( route( 'rs-filter@update', $rsf ), [ ...$form, 'peer_id' => '3', 'protocol' => '' ] )->assertSessionHasNoErrors();
        $rsf->refresh();
        $this->assertSame( [ null, null, null ], [ $rsf->protocol, $rsf->advertised_prefix, $rsf->received_prefix ] );
        $rsf->delete();

        $rsf = $this->createFilter( $user->custid );
        $this->put( route( 'rs-filter@update', $rsf ), [ ...$form, 'peer_id' => '0', 'protocol' => '4', 'advertised_prefix' => '192.0.2.0/24' ] )->assertSessionHasNoErrors();
        $rsf->refresh();
        $this->assertSame( [ null, '192.0.2.0/24', null ], [ $rsf->peer_id, $rsf->advertised_prefix, $rsf->received_prefix ] );
    }

    public function testUpdateOnlyChangesWhatIsOnTheForm(): void
    {
        $this->actingAs( $user = $this->getCustAdminUser() );
        $rsf = $this->createFilter( $user->custid );

        $this->put( route( 'rs-filter@update', $rsf ), [
            'peer_id' => '3', 'vlan_id' => '0', 'protocol' => '4', 'advertised_prefix' => '*', 'received_prefix' => '*', 'action_advertise' => 'AS_IS', 'action_receive' => 'AS_IS',
            'enabled' => '0', 'order_by' => '99', 'live' => 'x', 'customer_id' => '2',
        ] )->assertSessionHasNoErrors();

        $rsf->refresh();
        $this->assertSame( 'AS_IS', $rsf->action_advertise );
        $this->assertNull( $rsf->advertised_prefix );
        $this->assertSame( [ $user->custid, 1, 1, '' ], [ $rsf->customer_id, $rsf->enabled, $rsf->order_by, $rsf->live ] );
    }

    /**
     * A peer may have left the route servers, or the LAN, since the filter was made.
     */
    public function testEditShowsAPeerAndLanThatAreNoLongerAvailable(): void
    {
        $this->actingAs( $user = $this->getCustAdminUser() );
        $rsf = $this->createFilter( $user->custid );
        VlanInterface::whereHas( 'virtualInterface', fn( $q ) => $q->where( 'custid', 3 ) )->update( [ 'rsclient' => false ] );
        VlanInterface::where( 'vlanid', 1 )->update( [ 'rsclient' => false ] );
        $rsf->update( [ 'vlan_id' => 1 ] );

        $page = $this->get( route( 'rs-filter@edit', $rsf ) )->assertOk()->getContent();
        $this->assertMatchesRegularExpression( '/<option value="3" selected="selected">PCH DNS</', $page );
        $this->assertMatchesRegularExpression( '/<option value="1" selected="selected">Peering LAN 1</', $page );
    }

    public function testReadOnlyUsersAreNotOfferedChanges(): void
    {
        $admin = $this->getCustAdminUser();

        foreach( [ true, false ] as $hasFilters ) {
            $rsf = $hasFilters ? $this->createFilter( $admin->custid ) : null;
            foreach( [ [ $admin, true ], [ $this->getCustUser(), false ] ] as [ $user, $canChange ] ) {
                $page = $this->actingAs( $user )->get( route( 'rs-filter@list', $admin->custid ) )->assertOk();
                foreach( $hasFilters ? [ 'rs-filter@revert', 'rs-filter@commit' ] : [ 'rs-filter@create' ] as $route ) {
                    $canChange ? $page->assertSee( route( $route, $admin->custid ), false ) : $page->assertDontSee( route( $route, $admin->custid ), false );
                }
            }
            $rsf?->delete();
        }
    }

    private function createFilter( int $customer ): RouteServerFilter
    {
        $rsf = RouteServerFilter::make( [ 'peer_id' => 3, 'protocol' => 4, 'advertised_prefix' => '192.0.2.0/24', 'received_prefix' => '198.51.100.0/24',
            'action_advertise' => 'NO_ADVERTISE', 'action_receive' => 'AS_IS', 'enabled' => true, 'order_by' => 1, 'live' => '' ] );
        $rsf->customer_id = $customer;
        $rsf->save();
        return $rsf->refresh();
    }
}

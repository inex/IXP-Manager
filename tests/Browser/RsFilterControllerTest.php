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

use IXP\Models\Customer;
use IXP\Models\IrrdbPrefix;
use IXP\Models\RouteServerFilter;
use IXP\Models\RouteServerFilterProd;
use IXP\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;
use Tests\Trait\ModifiesEnv;

class RsFilterControllerTest extends DuskTestCase
{
    /** The customer of these tests. There is a list of its prefixes to choose from. */
    private const int CUSTOMER_ID = 5;

    /** A peer with a list of prefixes to choose from, and one with too many to list, so they are typed in */
    private const int PEER_WITH_LIST = 2;

    private const int PEER_WITHOUT_LIST = 3;

    use FillsForms;
    use ModifiesEnv;

    #[\Override]
    public function setUp(): void
    {
        $this->overrideEnv( [ 'IXP_FE_FRONTEND_DISABLED_RS_FILTERS' => 'false' ] );
        $this->awaitArtisanEnvReload();
        parent::setUp();
    }

    /**
     * @throws \Throwable
     */
    public function testSuperUser(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $browser->visit( '/admin/rs-filters/list-customers' )
                ->assertSee( 'Route Server Filtering :: Customers with Filters' );

            // can manage customers rs-filters
            $user = User::whereUsername( 'imcustadmin' )->firstOrFail();
            $customer = $user->customer;

            $this->testRsFiltersAsCustomer($browser, $customer);
        } );
    }

    /**
     * @throws \Throwable
     */
    public function testCustAdmin(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'imcustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );

            // admin middleware, not policy unfortunately.
            $browser->visit( '/admin/rs-filters/list-customers' )
                ->assertSee( 'Insufficient permissions' );


            // denied access to other customers resources
            $differentUser = User::whereUsername( 'hecustadmin' )->firstOrFail();

            // Can't see other customers filters. CustomerPolicy::listRsFilters
            $browser->visit( '/rs-filtering/' . $differentUser->custid )
                ->assertSee( '403' )
                ->assertSee( "This action is unauthorized" );

            // Can't visit create for other users. CustomerPolicy::listRsFilters
            $browser->visit( '/rs-filter/create/' . $differentUser->custid )
                ->assertSee( '403' )
                ->assertSee( "This action is unauthorized" );

            // can manage own customers rs-filters
            $user = User::whereUsername( 'imcustadmin' )->firstOrFail();
            $customer = $user->customer;

            $this->testRsFiltersAsCustomer($browser, $customer);
        } );
    }

    /**
     * @throws \Facebook\WebDriver\Exception\ElementClickInterceptedException
     * @throws \Facebook\WebDriver\Exception\NoSuchElementException
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     * @throws \Throwable
     */
    private function testRsFiltersAsCustomer(Browser $browser, Customer $customer): void
    {
        // Can see own RsFilters. CustomerPolicy::listRsFilters
        $browser->visit( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route Server Filtering" );

        $this->assertCount( 0, RouteServerFilter::whereCustomerId( $customer->id )->get() );
        $this->assertCount( 0, RouteServerFilterProd::whereCustomerId( $customer->id )->get() );

        /**
         * Test creating a RS Filter
         */
        // Create an RS Filter for our customer. CustomerPolicy::createRsFilter
        $browser->visit( '/rs-filter/create/' . $customer->id )
            ->press( 'Create' )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route Server Filter created" )
            ->assertSee( "Advertise As Is" )
            ->assertSee( "Your filters are not in sync with our production configuration" );

        // Assert staged rule table has 1 row
        $this->assertCount( 1, $browser->elements( "#staged-table-list tbody tr" ) );

        /**
         * Test reverting a staged change
         */
        // Click Revert on the warning box, and confirm. No more staged changes, nothing in production.
        // CustomerPolicy::revertRsFilters
        $browser->click( "#form-revert #submit-revert" )
            ->waitFor(self::DIALOG)
            ->waitForText( 'Are you sure you want to revert your changes?' )
            ->click( self::DIALOG_ACCEPT )
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Staged changes reverted." )
            ->assertSee( "You have no filters in production." );

        $this->assertCount( 0, $browser->elements( "#staged-table-list tbody tr" ) );

        /**
         * Test committing a staged change to production
         */
        // Go to Create page, create filter. CustomerPolicy::createRsFilter
        $browser->visit( '/rs-filter/create/' . $customer->id )
            ->press( 'Create' )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route Server Filter created" )
            ->assertSee( "Advertise As Is" )
            ->assertSee( "Your filters are not in sync with our production configuration" );

        // One row in staged rules table
        $this->assertCount( 1, $browser->elements( "#staged-table-list tbody tr" ) );

        // Click Commit on the warning box, and confirm. No more staged changes, 1 rule in production.
        // CustomerPolicy::commitRsFilter
        $browser->press( '#form-commit #submit-commit' )
            ->waitFor( self::DIALOG )
            ->waitForText( 'Are you sure you want to commit your changes to production?' )
            ->click( self::DIALOG_ACCEPT )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Staged changes commited. There is no information available as to how often the route servers are updated." )
            ->assertSee( "Your filters are in sync with our production configuration." );

        $this->assertCount( 0, $browser->elements( "#staged-table-list tbody tr" ) );
        $this->assertCount( 1, $browser->elements( "#production-table-list tbody tr" ) );

        $this->assertStagedMatchesProduction($customer);

        /**
         * Test deleting an RS filter
         */
        // Get that filter we just created, and click delete button. Confirm delete. RouteServerFilterPolicy::delete
        $rsFilter = RouteServerFilter::whereCustomerId( $customer->id )->orderBy( 'id', 'desc' )->first();
        // First test we can dismiss the dialog
        $browser->press( '#delete-rsf-' . $rsFilter->id )
            ->waitFor( self::DIALOG )
            ->waitForText( 'Do you want to delete this route server filter?' )
            ->click( self::DIALOG_ACCEPT )
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Route server filter deleted." )
            ->assertSee( "Your filters are not in sync with our production configuration. You can continue editing or:" )
            ->assertSee( "Commit now to remove all filters from production." );
        $this->assertNull( RouteServerFilter::whereId( $rsFilter->id )->first() );

        /**
         * Commit the delete, now no staged or production rules
         */
        // Commit changes, confirm action - now there's no staged or production rules. CustomerPolicy::commitRsFilters
        $browser->press( "#form-commit #submit-commit" )
            ->waitForText( 'Are you sure you want to commit your changes to production?' )
            ->click( self::DIALOG_ACCEPT )
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Staged changes commited. There is no information available as to how often the route servers are updated." )
            ->assertSee( "You have no filters in production." )
            ->assertSee( "No route server filters have been defined." );

        $this->assertCount( 0, $browser->elements( "#staged-table-list tbody tr" ) );
        $this->assertCount( 0, $browser->elements( "#production-table-list tbody tr" ) );

        $this->assertStagedMatchesProduction($customer);

        /**
         * Create RS filter and edit it
         */
        $browser->visit( '/rs-filter/create/' . $customer->id )
            ->assertSee( 'Create Route Server Filter' )
            ->press( 'Create' )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route Server Filter created" )
            ->assertSee( "Advertise As Is" )
            ->assertSee( "Your filters are not in sync with our production configuration" );

        // Get that filter we just created, and click the edit button
        $rsFilter = RouteServerFilter::whereCustomerId( $customer->id )->orderBy( 'id', 'desc' )->first();
        $this->assertEquals( RouteServerFilter::AS_IS, $rsFilter->action_receive );
        $this->assertEquals( RouteServerFilter::AS_IS, $rsFilter->action_advertise );

        // RouteServerFilterPolicy::edit
        $browser->click( '#edit-rsf-' . $rsFilter->id )
            ->waitForLocation( "/rs-filter/edit/" . $rsFilter->id )
            ->assertSee( "Edit Route Server Filter" )
            ->select( 'action_advertise', RouteServerFilter::PREPEND_ONCE )
            ->select( 'action_receive', RouteServerFilter::PREPEND_ONCE )
            ->press( "Save Changes" )
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Route Server Filter updated" );

        $rsFilter->refresh();
        $this->assertEquals( RouteServerFilter::PREPEND_ONCE, $rsFilter->action_receive );
        $this->assertEquals( RouteServerFilter::PREPEND_ONCE, $rsFilter->action_advertise );

        // View RSF, and can return to list. RouteServerFilterPolicy::view.
        $browser->click( '#view-rsf-' . $rsFilter->id )
            ->waitForLocation( "/rs-filter/view/" . $rsFilter->id )
            ->assertSee( "Route Server Filter / " . $rsFilter->id )
            ->element( "#list-customer-rsf" )
            ->click();
        $browser
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Route Server Filtering" );

        // View RSF, and can go to create form. Already tested policy, just testing nav.
        $browser->visit( "/rs-filter/view/" . $rsFilter->id )
            ->element( "#create-rsf" )
            ->click();
        $browser
            ->waitForLocation( "/rs-filter/create/" . $customer->id )
            ->assertSee( 'Create Route Server Filter' );

        // View RSF, and can go to edit form. Already tested policy, just testing nav.
        $browser->visit( "/rs-filter/view/" . $rsFilter->id )
            ->element( "#edit-rsf" )
            ->click();
        $browser
            ->waitForLocation( "/rs-filter/edit/" . $rsFilter->id )
            ->assertSee( 'Edit Route Server Filter' );


        // Create another RSF
        $browser->visit( "/rs-filter/create/" . $customer->id )
            ->assertSee( 'Create Route Server Filter' )
            ->select( "protocol", "4" )
            ->select( "vlan_id", "1" )
            ->waitFor( "#peer_id option[value='3']" )
            ->select( "peer_id", "3" )
            ->waitFor( "input#received_prefix:enabled" )
            ->select( "action_advertise", "PREPEND_THRICE" )
            ->select( "action_receive", "PREPEND_THRICE" )
            ->press( 'Create' )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route Server Filter created" );

        // Keep order of route server filters 'before', and swap array keys as we change order to test
        // change order
        $before = RouteServerFilter::whereCustomerId( $customer->id )->get()->all();
        $this->assertEquals( 1, $before[ 0 ]->order_by );
        $this->assertEquals( 2, $before[ 1 ]->order_by );

        // Top and bottom elements are disabled
        $browser
            ->assertAttribute('#change-rsf-order-up-' . $before[ 0 ]->id, 'disabled', 'true')
            ->assertAttribute('#change-rsf-order-down-' . $before[ 1 ]->id, 'disabled', 'true');

        // Move RSF down. Essentially swap the two RSF's.
        $browser->click( "#change-rsf-order-down-" . $rsFilter->id )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route server filter moved down" );

        $after = RouteServerFilter::whereCustomerId( $customer->id )->get()->all();
        $this->assertEquals( $before[ 0 ]->id, $after[ 1 ]->id );
        $this->assertEquals( 2, $after[ 1 ]->order_by );
        $this->assertEquals( $before[ 1 ]->id, $after[ 0 ]->id );
        $this->assertEquals( 1, $after[ 0 ]->order_by );

        // Top and bottom elements are disabled (and they swapped position)
        $browser
            ->assertAttribute('#change-rsf-order-up-' . $before[ 1 ]->id, 'disabled', 'true')
            ->assertAttribute('#change-rsf-order-down-' . $before[ 0 ]->id, 'disabled', 'true');

        // Move RSF back up. Essentially swap the two RSF's.
        $browser->click( "#change-rsf-order-up-" . $rsFilter->id )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route server filter moved up" );

        $after = RouteServerFilter::whereCustomerId( $customer->id )->get()->all();
        $this->assertEquals( $before[ 0 ]->id, $after[ 0 ]->id );
        $this->assertEquals( 1, $after[ 0 ]->order_by );
        $this->assertEquals( $before[ 1 ]->id, $after[ 1 ]->id );
        $this->assertEquals( 2, $after[ 1 ]->order_by );

        // Top and bottom elements are disabled - and they swapped back
        $browser
            ->assertAttribute('#change-rsf-order-up-' . $before[ 0 ]->id, 'disabled', 'true')
            ->assertAttribute('#change-rsf-order-down-' . $before[ 1 ]->id, 'disabled', 'true');

        $rsFilter->refresh();
        $this->assertEquals( 1, $rsFilter->enabled );

        // Toggle a RSF to disable
        $browser->click( "#toggle-rsf-" . $rsFilter->id )
            ->waitForLocation( '/rs-filtering/' . $customer->id )
            ->assertSee( "Route server filter disabled" );

        $rsFilter->refresh();
        $this->assertEquals( 0, $rsFilter->enabled );

        $browser->press( "#form-commit #submit-commit" )
            ->waitForText( 'Are you sure you want to commit your changes to production?' )
            ->click( self::DIALOG_ACCEPT )
            ->waitForLocation( "/rs-filtering/" . $customer->id )
            ->assertSee( "Staged changes commited. There is no information available as to how often the route servers are updated." )
            ->assertSee( "Your filters are in sync with our production configuration." );

        $this->assertStagedMatchesProduction($customer);

    }

    private function assertStagedMatchesProduction(Customer $customer): void
    {
        $keys = [ 'customer_id', 'peer_id', 'vlan_id', 'received_prefix', 'advertised_prefix',
            'protocol', 'action_advertise', 'action_receive', 'enabled', 'order_by' ];

        $project = fn( $query ) => $query->where( 'customer_id', $customer->id )
            ->orderBy( 'order_by' )
            ->get()
            ->map( fn( $row ) => $row->only( $keys ) )
            ->all();

        $this->assertEquals( $project( RouteServerFilter::query() ), $project( RouteServerFilterProd::query() ) );
    }

    /**
     * @throws \Throwable
     */
    public function testCustUser(): void
    {
        $this->browse( function( Browser $browser ) {
            // Create an RSF as custadmin so we have something to see
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'imcustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );
            $customer = User::where( 'username', 'imcustadmin' )->first()->customer;
            // Create another RSF
            $browser->visit( "/rs-filter/create/" . $customer->id )
                ->assertSee( 'Create Route Server Filter' )
                ->select( "protocol", "4" )
                ->select( "vlan_id", "1" )
                ->waitFor( "#peer_id option[value='3']" )
                ->select( "peer_id", "3" )
                ->waitFor( "input#received_prefix:enabled" )
                ->select( "action_advertise", "PREPEND_THRICE" )
                ->select( "action_receive", "PREPEND_THRICE" )
                ->press( 'Create' )
                ->waitForLocation( '/rs-filtering/' . $customer->id )
                ->assertSee( "Route Server Filter created" );

            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'imcustuser' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );

            // admin middleware, not policy unfortunately.
            $browser->visit( '/admin/rs-filters/list-customers' )
                ->assertSee( 'Insufficient permissions' );

            // denied access to other customers resources
            $differentUser = User::whereUsername( 'hecustuser' )->firstOrFail();
            // Can't see other customers filters. CustomerPolicy::listRsFilters
            $browser->visit( '/rs-filtering/' . $differentUser->custid )
                ->assertSee( '403' )
                ->assertSee( "This action is unauthorized" );
            // Can't visit create for other users. CustomerPolicy::listRsFilters
            $browser->visit( '/rs-filter/create/' . $differentUser->custid )
                ->assertSee( '403' )
                ->assertSee( "This action is unauthorized" );

            // read only access to own customers rs-filters
            $user = User::whereUsername( 'imcustuser' )->firstOrFail();
            $customer = $user->customer;

            // Can see own RsFilters. CustomerPolicy::listRsFilters
            $browser->visit( '/rs-filtering/' . $customer->id )
                ->assertSee( "Route Server Filtering" );

            // Assert staged rule table has 1 row
            $this->assertCount( 1, $browser->elements( "#staged-table-list tbody tr" ) );

            /**
             * Test creating a RS Filter is forbidden
             */
            // Create an RS Filter for our customer. CustomerPolicy::createRsFilter
            $browser->visit( '/rs-filter/create/' . $customer->id )
                ->assertSee( '403' )
                ->assertSee( "This action is unauthorized" )
                ->visit( "/rs-filtering/" . $customer->id );

            $rsFilter = $customer->routeServerFilters()->first();

            // View RSF, and can return to list. RouteServerFilterPolicy::view.
            $browser->click( '#view-rsf-' . $rsFilter->id )
                ->waitForLocation( "/rs-filter/view/" . $rsFilter->id )
                ->assertSee( "Route Server Filter / " . $rsFilter->id )
                ->element( "#list-customer-rsf" )
                ->click();
            $browser
                ->waitForLocation( "/rs-filtering/" . $customer->id )
                ->assertSee( "Route Server Filtering" );

        } );
    }

    /**
     * "All" is the default for the peer, LAN and protocol. It is stored as null, and is kept when a filter is edited.
     */
    public function testAllPeersLansAndProtocols(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $all    = [ 'peer_id' => '0', 'vlan_id' => '0', 'protocol' => '' ];
            $as_is  = [ 'action_advertise' => 'AS_IS', 'action_receive' => 'AS_IS' ];
            $before = $this->rows( RouteServerFilter::class );

            $browser->visit( '/rs-filter/create/5' );
            $this->assertFormShows( $browser, [ ...$all, ...$as_is ] );
            $browser->press( 'Create' )
                ->waitForText( 'Route Server Filter created' );

            $filter = RouteServerFilter::orderByDesc( 'id' )->first();
            $this->assertRowMatches( [ 'customer_id' => 5, 'peer_id' => '', 'vlan_id' => '', 'protocol' => '', ...$as_is ], $filter );
            $saved = $this->rowWithoutTimestamp( $filter );

            $browser->visit( "/rs-filter/edit/{$filter->id}" );
            $this->assertFormShows( $browser, [ ...$all, ...$as_is ] );
            $browser->press( 'Save Changes' )
                ->waitForText( 'Route Server Filter updated' );
            $this->assertSame( $saved, $this->rowWithoutTimestamp( $filter->refresh() ) );
            $this->assertSame( $before, $this->rows( RouteServerFilter::class, $filter->id ) );
        } );
    }

    /**
     * These filters are used in the route server configuration, so must never apply to more than is shown.
     */
    public function testPrefixesAreKept(): void
    {
        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $prefixes = $this->prefixes( self::CUSTOMER_ID );

            $browser->visit( '/rs-filter/create/' . self::CUSTOMER_ID );
            $this->choose( $browser, '4', self::PEER_WITHOUT_LIST );
            $browser->waitFor( 'select#advertised_prefix' )
                ->select( 'advertised_prefix', $prefixes[ 0 ] )
                ->select( 'action_advertise', 'NO_ADVERTISE' )
                ->select( 'action_receive', 'PREPEND_ONCE' );

            // what was typed in is still there if it is refused
            $browser->type( 'input#received_prefix', '192.0.2.0/33' )
                ->press( 'Create' )
                ->waitForText( 'Invalid IPv4 address in CIDR format' )
                ->waitFor( 'input#received_prefix' )
                ->waitFor( 'select#advertised_prefix' )
                ->assertInputValue( 'received_prefix', '192.0.2.0/33' )
                ->assertSelected( 'advertised_prefix', $prefixes[ 0 ] )
                ->assertSelected( 'peer_id', (string)self::PEER_WITHOUT_LIST )
                ->type( 'input#received_prefix', '192.0.2.0/24' )
                ->press( 'Create' )
                ->waitForText( 'Route Server Filter created' );

            $filter = RouteServerFilter::orderByDesc( 'id' )->firstOrFail();
            $values = [ 'customer_id' => self::CUSTOMER_ID, 'peer_id' => self::PEER_WITHOUT_LIST, 'vlan_id' => '', 'protocol' => '4', 'enabled' => '1',
                'advertised_prefix' => $prefixes[ 0 ], 'received_prefix' => '192.0.2.0/24', 'action_advertise' => 'NO_ADVERTISE', 'action_receive' => 'PREPEND_ONCE' ];
            $this->assertRowMatches( $values, $filter );
            $saved = $this->rowWithoutTimestamp( $filter );

            // save it without changes
            $this->edit( $browser, $filter );
            $browser->assertInputValue( 'received_prefix', '192.0.2.0/24' )
                ->assertSelected( 'advertised_prefix', $prefixes[ 0 ] );
            $this->save( $browser );
            $this->assertSame( $saved, $this->rowWithoutTimestamp( $filter->refresh() ) );

            // another LAN doesn't change them
            $this->edit( $browser, $filter );
            $browser->select( 'vlan_id', '1' )
                ->waitUntil( "document.querySelector( '#peer_id' ).value === '" . self::PEER_WITHOUT_LIST . "'" )
                ->pause( 500 )
                ->assertInputValue( 'received_prefix', '192.0.2.0/24' )
                ->assertSelected( 'advertised_prefix', $prefixes[ 0 ] );
            $this->save( $browser );
            $this->assertEquals( [ ...$saved, 'vlan_id' => 1 ], $this->rowWithoutTimestamp( $filter->refresh() ) );

            // a prefix that is no longer in the list is kept too
            $filter->update( [ 'advertised_prefix' => '198.51.100.0/24' ] );
            $this->edit( $browser, $filter );
            $browser->assertSelected( 'advertised_prefix', '198.51.100.0/24' );
            $this->save( $browser );
            $this->assertSame( '198.51.100.0/24', $filter->refresh()->advertised_prefix );
        } );
    }

    public function testChangingThePeerOrProtocol(): void
    {
        $filter = $this->filter();

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $filter ): void {
            $saved    = $this->rowWithoutTimestamp( $filter->refresh() );
            $tooSmall = $this->prefixes( self::PEER_WITH_LIST, '=', '/26' )[ 0 ];
            $received = $this->prefixes( self::PEER_WITH_LIST )[ 0 ];

            // what we receive depends on the peer, but not what we advertise
            $this->edit( $browser, $filter );
            $browser->select( 'peer_id', (string)self::PEER_WITH_LIST )
                ->waitFor( 'select#received_prefix' )
                ->assertSelected( 'received_prefix', '*' )
                ->assertSelected( 'advertised_prefix', $saved[ 'advertised_prefix' ] )
                ->select( 'received_prefix', $tooSmall )
                ->press( 'Save Changes' )
                ->waitForText( 'Invalid subnet, must be minimum 24' )
                ->waitFor( 'select#received_prefix' )
                ->assertSelected( 'received_prefix', $tooSmall )
                ->select( 'received_prefix', $received );
            $this->save( $browser );
            $saved = [ ...$saved, 'peer_id' => self::PEER_WITH_LIST, 'received_prefix' => $received ];
            $this->assertEquals( $saved, $this->rowWithoutTimestamp( $filter->refresh() ) );

            $this->edit( $browser, $filter );
            $browser->assertSelected( 'received_prefix', $received )
                ->select( 'peer_id', '0' )
                ->waitFor( 'input#received_prefix:disabled' )
                ->assertInputValue( 'received_prefix', '*' )
                ->assertSelected( 'advertised_prefix', $saved[ 'advertised_prefix' ] );
            $this->save( $browser );
            $saved = [ ...$saved, 'peer_id' => null, 'received_prefix' => null ];
            $this->assertEquals( $saved, $this->rowWithoutTimestamp( $filter->refresh() ) );

            // a prefix is only of one protocol
            $this->edit( $browser, $filter );
            $browser->select( 'protocol', '' )
                ->waitFor( 'input#advertised_prefix:disabled' )
                ->assertInputValue( 'advertised_prefix', '*' );
            $this->save( $browser );
            $this->assertEquals( [ ...$saved, 'protocol' => null, 'advertised_prefix' => null ], $this->rowWithoutTimestamp( $filter->refresh() ) );
        } );
    }

    /**
     * The list of peers is loaded again for each of these, and they may be changed before that is done.
     */
    public function testThePeerIsKept(): void
    {
        $filter = $this->filter();

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $filter ): void {
            $saved = $this->rowWithoutTimestamp( $filter->refresh() );

            $this->edit( $browser, $filter );
            $browser->script( "
                const original = window.fetch;
                window.requests = 0;
                window.waiting  = 0;
                window.fetch = ( ...request ) => {
                    window.requests++;
                    window.waiting++;
                    return original( ...request ).finally( () => setTimeout( () => window.waiting--, 200 ) );
                };
                const vlan = document.querySelector( '#vlan_id' );
                [ '1', '0', '1' ].forEach( value => {
                    vlan.value = value;
                    vlan.dispatchEvent( new Event( 'change', { bubbles: true } ) );
                } );
            " );
            $browser->waitUntil( 'window.requests > 3 && window.waiting === 0' )
                ->assertSelected( 'peer_id', (string)self::PEER_WITHOUT_LIST )
                ->assertInputValue( 'received_prefix', '192.0.2.0/24' );
            $this->save( $browser );
            $this->assertEquals( [ ...$saved, 'vlan_id' => 1 ], $this->rowWithoutTimestamp( $filter->refresh() ) );
        } );
    }

    public function testDisableAndEnable(): void
    {
        $filter = $this->filter();

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $filter ): void {
            $saved = $this->rowWithoutTimestamp( $filter->refresh() );

            $browser->visit( '/rs-filtering/' . self::CUSTOMER_ID );
            foreach( [ 'disabled' => 0, 'enabled' => 1 ] as $status => $enabled ) {
                $browser->waitForReload( fn( Browser $browser ) => $browser->click( "#toggle-rsf-{$filter->id}" ) )
                    ->waitForText( "Route server filter {$status}." );
                $this->assertEquals( [ ...$saved, 'enabled' => $enabled ], $this->rowWithoutTimestamp( $filter->refresh() ) );
            }
        } );
    }

    private function filter(): RouteServerFilter
    {
        $filter = RouteServerFilter::make( [
            'peer_id' => self::PEER_WITHOUT_LIST, 'protocol' => 4, 'received_prefix' => '192.0.2.0/24', 'advertised_prefix' => $this->prefixes( self::CUSTOMER_ID )[ 0 ],
            'action_advertise' => 'NO_ADVERTISE', 'action_receive' => 'PREPEND_ONCE', 'enabled' => true, 'order_by' => 1,
        ] );
        $filter->customer_id = self::CUSTOMER_ID;
        $filter->save();
        return $filter;
    }

    private function prefixes( int $customer, string $operator = '<=', string $size = '/24' ): array
    {
        return IrrdbPrefix::where( [ 'customer_id' => $customer, 'protocol' => 4 ] )
            ->whereRaw( "RIGHT( prefix, 3 ) {$operator} ?", [ $size ] )
            ->pluck( 'prefix' )->all();
    }

    private function choose( Browser $browser, string $protocol, int $peer ): void
    {
        $browser->select( 'protocol', $protocol )
            ->waitFor( "#peer_id option[value='{$peer}']" )
            ->select( 'peer_id', (string)$peer );
    }

    private function edit( Browser $browser, RouteServerFilter $filter ): void
    {
        $browser->visit( "/rs-filter/edit/{$filter->id}" )
            ->waitFor( '#advertised_prefix' )
            ->waitFor( '#received_prefix' );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Route Server Filter updated' );
    }
}

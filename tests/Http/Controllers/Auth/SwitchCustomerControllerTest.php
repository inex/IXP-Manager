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

namespace Tests\Http\Controllers\Auth;

use IXP\Models\Customer;
use IXP\Models\CustomerToUser;
use IXP\Models\User;
use IXP\Models\UserLoginHistory;
use Tests\TestCase;

class SwitchCustomerControllerTest extends TestCase
{
    /** The customer of imcustadmin, and another that they are linked to in these tests */
    private const int CUSTOMER_ID = 5;

    private const int OTHER_CUSTOMER_ID = 2;

    private int $lastLoginId;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->lastLoginId = (int)UserLoginHistory::max( 'id' );
    }

    public function testSwitch(): void
    {
        $user  = $this->getCustAdminUser( 'imcustadmin' );
        $other = $this->link( $user, self::OTHER_CUSTOMER_ID );
        $own   = $user->currentCustomerToUser->getAttributes();

        $this->actingAs( $user )
            ->post( route( 'switch-customer@switch', self::OTHER_CUSTOMER_ID ) )
            ->assertRedirect( '/' );

        $this->assertSame( self::OTHER_CUSTOMER_ID, $user->refresh()->custid );
        $this->assertSame( User::AUTH_CUSTUSER, $user->privs() );
        $this->assertSame( 'SwitchCustomer', $other->refresh()->last_login_via );
        $this->assertSame( '127.0.0.1', $other->last_login_from );
        $this->assertSame( [ [ 'customer_to_user_id' => $other->id, 'via' => 'SwitchCustomer' ] ], $this->logins() );
        $this->assertSame( $own, CustomerToUser::findOrFail( $own[ 'id' ] )->getAttributes() );
    }

    public function testOnlyToTheirOwnActiveCustomers(): void
    {
        $user = $this->getCustAdminUser( 'imcustadmin' );
        $this->actingAs( $user );

        $this->post( route( 'switch-customer@switch', self::OTHER_CUSTOMER_ID ) )->assertRedirect( '/' );
        $this->assertNotSwitched( $user, 'not linked' );

        $link = $this->link( $user, self::OTHER_CUSTOMER_ID )->refresh()->getAttributes();
        foreach( [
            'suspended' => [ 'status' => Customer::STATUS_SUSPENDED, 'dateleave' => null ],
            'left'      => [ 'status' => Customer::STATUS_NORMAL, 'dateleave' => '2020-01-01' ],
        ] as $why => $attributes ) {
            Customer::findOrFail( self::OTHER_CUSTOMER_ID )->forceFill( $attributes )->save();
            $this->post( route( 'switch-customer@switch', self::OTHER_CUSTOMER_ID ) )->assertRedirect( '/' );
            $this->assertNotSwitched( $user, $why );
            $this->assertSame( $link, CustomerToUser::findOrFail( $link[ 'id' ] )->getAttributes(), $why );
        }

        $this->get( route( 'switch-customer@switch', self::OTHER_CUSTOMER_ID ) )->assertMethodNotAllowed();
        $this->post( route( 'switch-customer@switch', 9999 ) )->assertNotFound();
    }

    /**
     * It is not the user who is logging in, as when a superuser logs in as them.
     */
    public function testNotRecordedAsALoginIfLoggedInAsAnotherUser(): void
    {
        $user = $this->getCustAdminUser( 'imcustadmin' );
        $link = $this->link( $user, self::OTHER_CUSTOMER_ID )->refresh()->getAttributes();

        $this->actingAs( $this->getSuperUser() )->post( route( 'switch-user@switch', $user->currentCustomerToUser ) );
        $this->assertAuthenticatedAs( $user );
        $this->post( route( 'switch-customer@switch', self::OTHER_CUSTOMER_ID ) );
        $this->assertSame( self::OTHER_CUSTOMER_ID, $user->refresh()->custid );
        $this->assertSame( $link, CustomerToUser::findOrFail( $link[ 'id' ] )->getAttributes() );
        $this->assertSame( [], $this->logins() );

        // the user's customer is as it was when the superuser is done
        $this->post( route( 'switch-user@switchBack' ) );
        $this->assertAuthenticatedAs( $this->getSuperUser() );
        $this->assertSame( self::CUSTOMER_ID, $user->refresh()->custid );
    }

    public function testSwitchBackIfTheUserIsNoLongerLinked(): void
    {
        $user = $this->getCustAdminUser( 'imcustadmin' );
        $link = $this->link( $user, self::OTHER_CUSTOMER_ID );

        $this->actingAs( $this->getSuperUser() )->post( route( 'switch-user@switch', $link ) );
        $link->delete();
        $user->refresh()->forceFill( [ 'custid' => self::CUSTOMER_ID ] )->save();
        app( 'auth' )->forgetGuards(); // load the user again, as the next request would

        $this->post( route( 'switch-user@switchBack' ) )->assertRedirect( '/' );
        $this->assertAuthenticatedAs( $this->getSuperUser() );
        $this->assertFalse( session()->has( 'switched_user_from' ) );
        $this->assertSame( self::CUSTOMER_ID, $user->refresh()->custid );
    }

    public function testSwitchBackIfTheUserLeftTheirOwnCustomer(): void
    {
        $user = $this->getCustAdminUser( 'imcustadmin' );
        $own  = $user->currentCustomerToUser;
        $link = $this->link( $user, self::OTHER_CUSTOMER_ID );

        $this->actingAs( $this->getSuperUser() )->post( route( 'switch-user@switch', $link ) );
        $own->userLoginHistories()->delete();
        $own->delete();

        $this->post( route( 'switch-user@switchBack' ) )->assertRedirect( '/' );
        $this->assertAuthenticatedAs( $this->getSuperUser() );
        $this->assertSame( self::OTHER_CUSTOMER_ID, $user->refresh()->custid );
    }

    private function link( User $user, int $customer ): CustomerToUser
    {
        return CustomerToUser::forceCreate( [ 'user_id' => $user->id, 'customer_id' => $customer, 'privs' => User::AUTH_CUSTUSER ] );
    }

    private function assertNotSwitched( User $user, string $why ): void
    {
        $this->assertSame( self::CUSTOMER_ID, $user->refresh()->custid, $why );
        $this->assertSame( [], $this->logins(), $why );
    }

    private function logins(): array
    {
        return UserLoginHistory::where( 'id', '>', $this->lastLoginId )->orderBy( 'id' )->get( [ 'customer_to_user_id', 'via' ] )->toArray();
    }
}

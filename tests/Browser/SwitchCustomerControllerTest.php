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
use IXP\Models\CustomerToUser;
use IXP\Models\User;
use IXP\Models\UserLoginHistory;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

/**
 * What is refused is tested in tests/Http/Controllers/Auth/SwitchCustomerControllerTest.php
 */
class SwitchCustomerControllerTest extends DuskTestCase
{
    use FillsForms;

    /** The customer of imcustadmin, where they are an administrator */
    private const int IMAGINE = 5;

    /** Linked to in these tests: a normal user, and of a customer that is suspended */
    private const int HEANET = 2;

    private const int SUSPENDED = 3;

    public function testSwitchCustomer(): void
    {
        $user = $this->linkedUser();

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $user ): void {
            $customers = $this->rows( Customer::class );
            $others    = $this->rows( User::class, $user->id );
            $before    = $this->rowWithoutTimestamp( $user->refresh() );
            $imagine   = CustomerToUser::where( [ 'user_id' => $user->id, 'customer_id' => self::IMAGINE ] )->firstOrFail();
            $links     = $this->rows( CustomerToUser::class );
            $logins    = UserLoginHistory::count();

            $this->openMenu( $browser );
            $browser->assertSeeIn( 'span#switch-cust-' . self::IMAGINE . '.active', 'Imagine' )
                ->assertSeeIn( 'button#switch-cust-' . self::HEANET, 'HEAnet' )
                ->assertMissing( '#switch-cust-' . self::SUSPENDED );

            // to a customer where they have fewer privileges
            $this->switchTo( $browser, self::HEANET, 'HEAnet' );
            $browser->visit( '/dashboard/details' )
                ->waitFor( '#details.show' )
                ->assertMissing( '#noc [type="submit"]' );
            $this->assertSame( [ ...$before, 'custid' => self::HEANET ], $this->rowWithoutTimestamp( $user->refresh() ) );

            $link = CustomerToUser::where( [ 'user_id' => $user->id, 'customer_id' => self::HEANET ] )->firstOrFail();
            $this->assertSame( 'SwitchCustomer', $link->last_login_via );
            $this->assertSame( $logins + 1, UserLoginHistory::count() );
            $this->assertSame(
                array_diff_key( $links, [ $link->id => true ] ),
                array_diff_key( $this->rows( CustomerToUser::class ), [ $link->id => true ] )
            );

            // it is kept when they next log in, and they can go back
            $browser->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'imcustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );
            $this->openMenu( $browser );
            $browser->assertSeeIn( 'span#switch-cust-' . self::HEANET . '.active', 'HEAnet' );

            $this->switchTo( $browser, self::IMAGINE, 'Imagine' );
            $browser->visit( '/dashboard/details' )
                ->waitFor( '#details.show' )
                ->assertVisible( '#noc [type="submit"]' );
            $this->assertSame( $before, $this->rowWithoutTimestamp( $user->refresh() ) );
            $this->assertSame( 'SwitchCustomer', $imagine->refresh()->last_login_via );

            $this->assertSame( $customers, $this->rows( Customer::class ) );
            $this->assertSame( $others, $this->rows( User::class, $user->id ) );
        } );
    }

    public function testNothingToSwitchToWithOneCustomer(): void
    {
        $this->browseAs( 'imcustadmin', function( Browser $browser ): void {
            $this->openMenu( $browser );
            $browser->assertDontSeeIn( '#my-account-dd', 'Switch to:' )
                ->assertMissing( '#switch-cust-' . self::IMAGINE );
        } );
    }

    /**
     * A superuser who is logged in as another user can see each of that user's customers, and leaves them as they were.
     */
    public function testWhenLoggedInAsAnotherUser(): void
    {
        $user = $this->linkedUser();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $user ): void {
            $before = $this->rowWithoutTimestamp( $user->refresh() );
            $links  = $this->rows( CustomerToUser::class );
            $logins = UserLoginHistory::count();

            $c2u = CustomerToUser::where( [ 'user_id' => $user->id, 'customer_id' => self::IMAGINE ] )->firstOrFail();
            $browser->visit( '/admin/customer/overview/' . self::IMAGINE . '/users' )
                ->waitFor( "button[form='form-switch-user-{$c2u->id}']" )
                ->click( "button[form='form-switch-user-{$c2u->id}']" );
            $browser->waitForLocation( '/dashboard' );

            $this->openMenu( $browser );
            $this->switchTo( $browser, self::HEANET, 'HEAnet' );
            $browser->click( '#nav-item-switch-user-back' )
                ->waitForText( 'You are now logged in as travis' );

            $this->assertSame( $before, $this->rowWithoutTimestamp( $user->refresh() ) );
            $this->assertSame( $links, $this->rows( CustomerToUser::class ) );
            $this->assertSame( $logins, UserLoginHistory::count() );
        } );
    }

    private function linkedUser(): User
    {
        $user = User::whereUsername( 'imcustadmin' )->firstOrFail();
        foreach( [ self::HEANET, self::SUSPENDED ] as $customer ) {
            CustomerToUser::forceCreate( [ 'user_id' => $user->id, 'customer_id' => $customer, 'privs' => User::AUTH_CUSTUSER ] );
        }
        Customer::findOrFail( self::SUSPENDED )->forceFill( [ 'status' => Customer::STATUS_SUSPENDED ] )->save();
        return $user;
    }

    private function openMenu( Browser $browser ): void
    {
        $browser->click( '#my-account' )
            ->waitFor( '#my-account-dd.show' );
    }

    private function switchTo( Browser $browser, int $customer, string $name ): void
    {
        $browser->click( 'button#switch-cust-' . $customer )
            ->waitForText( "You are now logged in for {$name}." )
            ->assertPathIs( '/dashboard' );
        $this->openMenu( $browser );
        $browser->assertSeeIn( 'span#switch-cust-' . $customer . '.active', $name )
            ->click( '#my-account' )
            ->waitUntilMissing( '#my-account-dd.show' );
    }
}

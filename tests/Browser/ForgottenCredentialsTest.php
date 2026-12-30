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

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use IXP\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

/**
 * The emails, and who may do what, are tested in tests/Http/Controllers/Auth/ForgottenCredentialsTest.php
 */
class ForgottenCredentialsTest extends DuskTestCase
{
    use FillsForms;

    private const string PASSWORD = 'correct-horse-battery';

    public function testAskForAUsernameAndAPasswordReset(): void
    {
        $this->browse( function( Browser $browser ): void {
            $users = $this->rows( User::class );

            $browser->visit( '/logout' )
                ->visit( '/login' )
                ->clickLink( 'Forgot Password?' )
                ->waitForLocation( '/password/forgot' )
                ->clickLink( 'Forgot Username?' )
                ->waitForLocation( '/username' );

            $this->submit( $browser, [ 'email' => 'not-an-email' ], 'The email must be a valid email address.' );
            $browser->assertPathIs( '/username' )
                ->assertInputValue( 'email', 'not-an-email' );

            $this->submit( $browser, [ 'email' => 'imagine-custuser@example.com' ], 'an email listing those users has been sent to you' );
            $browser->assertPathIs( '/login' );

            $browser->visit( '/password/forgot' );
            $this->submit( $browser, [ 'username' => '' ], 'The username field is required.' );
            $browser->assertPathIs( '/password/forgot' );
            $this->assertSame( 0, DB::table( 'password_resets' )->count() );

            $this->submit( $browser, [ 'username' => 'imcustuser' ], 'a password reset link has been sent to you' );
            $browser->assertPathIs( '/login' );
            $this->assertSame( 1, DB::table( 'password_resets' )->count() );

            $this->assertSame( $users, $this->rows( User::class ) );
        } );
    }

    public function testResetPassword(): void
    {
        $this->browse( function( Browser $browser ): void {
            $user   = User::whereUsername( 'imcustuser' )->firstOrFail();
            $others = $this->rows( User::class, $user->id );
            $before = $this->rowWithoutTimestamp( $user );
            $token  = Password::broker()->createToken( $user );

            $browser->visit( '/logout' )
                ->visit( route( 'reset-password@show-reset-form', [ 'token' => $token, 'username' => 'imcustuser' ] ) )
                ->assertInputValue( 'username', 'imcustuser' )
                ->assertInputValue( 'token', $token )
                ->clickLink( 'Show password policy' );
            $this->waitForModal( $browser, '.bootbox' );
            $browser->assertSeeIn( '.bootbox', 'Minimum length is 8 characters' )
                ->press( 'Close' )
                ->waitUntilMissing( '.bootbox' );

            // what is refused changes nothing, and what was typed is kept
            $passwords = [ 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD ];
            foreach( [
                'The password confirmation does not match.'   => [ 'username' => 'imcustuser', 'token' => $token, 'password_confirmation' => 'different' ],
                'The password must be at least 8 characters.' => [ 'username' => 'imcustuser', 'token' => $token, 'password' => 'short', 'password_confirmation' => 'short' ],
                'The token field is required.'                      => [ 'username' => 'imcustuser', 'token' => '' ],
                'This password reset token is invalid.'             => [ 'username' => 'hecustuser', 'token' => 'typed-' . $token ],
            ] as $message => $form ) {
                $this->submit( $browser, [ ...$passwords, ...$form ], $message );
                $browser->assertInputValue( 'username', $form[ 'username' ] )
                    ->assertInputValue( 'token', $form[ 'token' ] )
                    ->assertInputValue( 'password', '' );
                $this->assertSame( $before, $this->rowWithoutTimestamp( $user->refresh() ), $message );
            }

            $this->submit( $browser, [ ...$passwords, 'username' => 'imcustuser', 'token' => $token ], 'Your password has been reset!' );
            $browser->assertPathIs( '/login' )
                ->assertInputValue( 'username', 'imcustuser' );

            // only the password changed, and it is the one that was typed
            $after = $this->rowWithoutTimestamp( $user->refresh() );
            $this->assertNotSame( $before[ 'password' ], $after[ 'password' ] );
            $this->assertSame( $before, [ ...$after, 'password' => $before[ 'password' ] ] );
            $this->assertSame( $others, $this->rows( User::class, $user->id ) );

            $browser->type( 'password', 'travisci' )
                ->waitForReload( fn( Browser $browser ) => $browser->press( '#login-btn' ) )
                ->assertPathIs( '/login' )
                ->type( 'password', self::PASSWORD )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );
        } );
    }

    private function submit( Browser $browser, array $values, string $message ): void
    {
        foreach( $values as $name => $value ) {
            $browser->type( $name, $value );
        }
        $browser->waitForReload( fn( Browser $browser ) => $browser->press( 'form [type="submit"]' ) )
            ->waitForText( $message );
    }
}

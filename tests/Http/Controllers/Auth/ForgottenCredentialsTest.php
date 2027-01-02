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

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use IXP\Mail\Auth\ForgotPassword;
use IXP\Mail\Auth\ForgotUsername;
use IXP\Mail\Auth\PasswordReset;
use IXP\Mail\User\UserCreated;
use IXP\Models\User;
use IXP\Models\UserRememberToken;
use Tests\TestCase;

class ForgottenCredentialsTest extends TestCase
{
    private const string PASSWORD = 'correct-horse-battery';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function testResetPasswordWithTheEmailedLink(): void
    {
        $user = $this->getCustUser( 'imcustuser' );
        $user->forceFill( [ 'password_fail_count' => 3 ] )->save();
        $this->remember( $user );
        $this->remember( $this->getSuperUser() );
        $others = User::where( 'id', '!=', $user->id )->pluck( 'password', 'id' )->all();

        $this->post( route( 'forgot-password@reset-email' ), [ 'username' => 'imcustuser' ] )->assertRedirectToRoute( 'login@showForm' );
        $mail = $this->sentTo( ForgotPassword::class, $user->email );
        $link = route( 'reset-password@show-reset-form', [ 'token' => $mail->token, 'username' => 'imcustuser' ] );
        $mail->assertSeeInHtml( $link );

        $this->get( $link )
            ->assertOk()
            ->assertSee( 'value="imcustuser"', false )
            ->assertSee( 'value="' . $mail->token . '"', false );

        $this->reset( 'imcustuser', $mail->token )->assertRedirectToRoute( 'login@showForm' );
        $user->refresh();
        $this->assertTrue( Hash::check( self::PASSWORD, $user->password ) );
        $this->assertSame( 0, $user->password_fail_count );
        $this->sentTo( PasswordReset::class, $user->email );
        $this->assertSame( $others, User::where( 'id', '!=', $user->id )->pluck( 'password', 'id' )->all() );

        // whoever was remembered may be why they reset it
        $this->assertSame( 0, $user->userRememberTokens()->count() );
        $this->assertSame( 1, $this->getSuperUser()->userRememberTokens()->count() );

        $this->get( route( 'login@showForm' ) )
            ->assertSee( 'Your password has been reset!' )
            ->assertSee( 'value="imcustuser"', false );

        // it only works once
        $this->reset( 'imcustuser', $mail->token, 'another-password' );
        $this->assertTrue( Hash::check( self::PASSWORD, $user->refresh()->password ) );
    }

    public function testDoesNotSayWhichUsersExist(): void
    {
        $responses = [];
        foreach( [ 'imcustuser', 'nobody' ] as $username ) {
            $this->post( route( 'forgot-password@reset-email' ), [ 'username' => $username ] )->assertRedirectToRoute( 'login@showForm' );
            $responses[ 'forgot' ][] = $this->alert( 'login@showForm' );

            $this->reset( $username, 'not-a-token' );
            $responses[ 'reset' ][] = $this->alert( 'login@showForm' );
        }
        foreach( [ 'imagine-custuser@example.com', 'nobody@example.com' ] as $email ) {
            $this->post( route( 'forgot-password@username-email' ), [ 'email' => $email ] )->assertRedirectToRoute( 'login@showForm' );
            $responses[ 'username' ][] = $this->alert( 'login@showForm' );
        }

        foreach( $responses as $form => [ $exists, $doesNot ] ) {
            $this->assertNotEmpty( $exists );
            $this->assertSame( $exists, $doesNot, $form );
        }
        $this->assertStringContainsString( 'This password reset token is invalid.', $responses[ 'reset' ][ 0 ] );
    }

    public function testUsernamesAreSentIfAUserHasNoCustomer(): void
    {
        $users = User::whereIn( 'username', [ 'imcustuser', 'hecustuser' ] )->get();
        $users->each( fn( User $user ) => $user->forceFill( [ 'email' => 'joe@example.com' ] )->save() );
        $users[ 1 ]->forceFill( [ 'custid' => null ] )->save(); // their customer was deleted

        $this->post( route( 'forgot-password@username-email' ), [ 'email' => 'joe@example.com' ] )->assertRedirectToRoute( 'login@showForm' );

        $mail = Mail::sent( ForgotUsername::class )->sole();
        $mail->assertTo( 'joe@example.com' );
        $mail->assertSeeInHtml( 'imcustuser' )->assertSeeInHtml( 'hecustuser' );
    }

    /**
     * The form asks for the username, so a link does not have to include it.
     */
    public function testResetFormWithoutUsername(): void
    {
        $this->get( route( 'reset-password@show-reset-form', 'a-token' ) )
            ->assertOk()
            ->assertSee( 'value="a-token"', false );
    }

    public function testLinksToTheForms(): void
    {
        $this->get( '/auth/lost-password' )->assertRedirectToRoute( 'forgot-password@show-form' );
        $this->get( '/auth/lost-username' )->assertRedirectToRoute( 'forgot-password@showUsernameForm' );

        new UserCreated( $this->getCustUser() )
            ->assertSeeInHtml( 'href="' . route( 'forgot-password@show-form' ) . '"', false );
    }

    private function reset( string $username, string $token, string $password = self::PASSWORD ): TestResponse
    {
        return $this->post( route( 'reset-password@reset' ), [
            'username' => $username, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ] );
    }

    private function remember( User $user ): void
    {
        UserRememberToken::forceCreate( [ 'user_id' => $user->id, 'token' => 'token-' . $user->id, 'device' => 'Test', 'ip' => '192.0.2.1', 'expires' => now()->addDay(), 'is_2fa_complete' => false ] );
    }

    /**
     * @template T of \Illuminate\Mail\Mailable
     * @param class-string<T> $class
     * @return T
     */
    private function sentTo( string $class, string $email )
    {
        return Mail::sent( $class, fn( $mail ): bool => $mail->hasTo( $email ) )->sole();
    }

    private function alert( string $route ): string
    {
        preg_match( '/class="alert .*?<div class="flex-grow-1 ms-3">(.*?)<\/div>/s', $this->get( route( $route ) )->assertOk()->getContent(), $matches );
        return trim( strip_tags( $matches[ 1 ] ?? '' ) );
    }
}

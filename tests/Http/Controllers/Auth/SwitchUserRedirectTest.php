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

use IXP\Models\CustomerToUser;
use IXP\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Switching back from another user returns to the page the switch started from,
 * but only when that page is on this application.
 */
class SwitchUserRedirectTest extends TestCase
{
    /**
     * @return array<string, array{0: string|null, 1: string}> referer => expected redirect after switching back
     */
    public static function refererProvider(): array
    {
        $base = 'http://127.0.0.1:8000';

        return [
            'page on this application'  => [ $base . '/user/list', $base . '/user/list' ],
            'application root'          => [ $base, $base ],
            'other site'                => [ 'https://evil.example/phish', '/' ],
            'host that extends ours'    => [ 'http://127.0.0.1:8000.evil.example/', '/' ],
            'protocol relative path'    => [ 'https://evil.example//attacker.example', '/' ],
            'no referer'                => [ null, '/' ],
        ];
    }

    #[DataProvider( 'refererProvider' )]
    public function testSwitchBackOnlyRedirectsWithinTheApplication( ?string $referer, string $expected ): void
    {
        $superUser = $this->getSuperUser();
        $c2u       = $this->customerToUser( 'hecustuser' );

        $headers = $referer === null ? [] : [ 'referer' => $referer ];

        $this->actingAs( $superUser )
            ->withHeaders( $headers )
            ->post( route( 'switch-user@switch', [ 'c2u' => $c2u->id ] ) )
            ->assertRedirect( '/' )
            ->assertSessionHas( 'redirect_after_switch_back', $expected );

        $this->post( route( 'switch-user@switchBack' ) )
            ->assertRedirect( $expected );

        $this->assertSame( $superUser->id, auth()->id() );
    }

    /**
     * A session started before the check existed may already hold an off-site URL.
     */
    public function testSwitchBackIgnoresOffSiteUrlAlreadyInSession(): void
    {
        $superUser = $this->getSuperUser();
        $c2u       = $this->customerToUser( 'hecustuser' );

        $this->actingAs( $c2u->user )
            ->withSession( [
                'switched_user_from'         => $superUser->id,
                'switched_c2u_to'            => $c2u->id,
                'switched_customer_from'     => $c2u->user->custid,
                'redirect_after_switch_back' => 'https://evil.example/phish',
            ] )
            ->post( route( 'switch-user@switchBack' ) )
            ->assertRedirect( '/' );
    }

    private function customerToUser( string $username ): CustomerToUser
    {
        $user = User::whereUsername( $username )->firstOrFail();

        return CustomerToUser::where( 'user_id', $user->id )
            ->where( 'customer_id', $user->custid )
            ->firstOrFail();
    }
}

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

namespace Tests\Http\Controllers\Services;

use Illuminate\Foundation\Application;
use IXP\Models\Router;
use IXP\Models\User2FA;
use PragmaRX\Google2FALaravel\Google2FA;
use Tests\TestCase;

class LookingGlassTest extends TestCase
{
    /**
     * Provide custom configuration early so 2FA routes are registered
     */
    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        $app['config']->set( [
            'google2fa.enabled' => true,
            'ixp_fe.frontend.disabled.lg' => false,
        ] );
    }

    public function test2FAMiddlewareActive(): void
    {
        $user = $this->getSuperUser();
        $user2FA = User2FA::setupForUser( $user, "secret" );
        $user2FA->enable();

        $this->actingAs( $user )
            ->get( route( 'lg::index' ) )
            ->assertRedirectToRoute('2fa@showForm');

        // Simulate passing 2FA
        $google2FA = new Google2FA( request() );
        $google2FA->login();

        // Try again and it works now
        $this->actingAs( $user )
            ->get( route( 'lg::index' ) )
            ->assertOk();
    }

    /**
     * To be fixed up
     */
    public function testLgApiEnforce2FAAlso(): void
    {
        $user = $this->getSuperUser();
        $user2FA = User2FA::setupForUser( $user, "secret" );
        $user2FA->enable();

        // checks in middleware..
        $router = Router::whereHandle('rs1-lan1-ipv4')->first();
        $router->api_type = Router::API_TYPE_BIRDSEYE;
        $router->save();

        $this->actingAs( $user )
            ->get( route( 'lg-api::status', [
                'handle' => 'rs1-lan1-ipv4',
            ] ) )
            ->assertRedirectToRoute('2fa@showForm');

        // Simulate passing 2FA
        $google2FA = new Google2FA( request() );
        $google2FA->login();

        // Try again and it works now
        $this->actingAs( $user )
            ->get( route( 'lg-api::status', [
                'handle' => 'rs1-lan1-ipv4',
            ] ) )
            ->assertOk();
    }
}
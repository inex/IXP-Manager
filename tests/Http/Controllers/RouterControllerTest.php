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

use IXP\Models\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouterControllerTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<string, bool|null>}> route => what a superuser changes with it
     */
    public static function actionProvider(): array
    {
        return [
            'pause'            => [ 'router@pause', [ 'pause_updates' => 1 ] ],
            'resume'           => [ 'router@resume', [ 'pause_updates' => 0 ] ],
            'reset timestamps' => [ 'router@resetUpdateTimestamps', [ 'last_update_started' => null, 'last_updated' => null ] ],
        ];
    }

    #[DataProvider( 'actionProvider' )]
    public function testOnlySuperusersCanControlUpdates( string $route, array $changes ): void
    {
        $router = Router::whereHandle( 'rs1-lan1-ipv4' )->firstOrFail();
        $router->forceFill( [
            'pause_updates'       => $route === 'router@resume',
            'last_update_started' => now()->subHour(),
            'last_updated'        => now()->subDay(),
        ] )->save();
        $before = $router->refresh()->getAttributes();

        $this->post( route( $route, $router ) )->assertRedirectToRoute( 'login@showForm' );
        foreach( [ $this->getCustUser(), $this->getCustAdminUser() ] as $user ) {
            $this->actingAs( $user )->post( route( $route, $router ) );
            $this->assertSame( $before, $router->refresh()->getAttributes() );
        }

        $this->actingAs( $this->getSuperUser() );
        $this->get( route( $route, $router ) )->assertMethodNotAllowed();
        $this->assertSame( $before, $router->refresh()->getAttributes() );

        $this->post( route( $route, $router ) )->assertRedirectToRoute( 'router@list' );
        $this->assertSame(
            [ ...$before, ...$changes, 'updated_at' => null ],
            [ ...$router->refresh()->getAttributes(), 'updated_at' => null ]
        );
    }

    public function testOldGenerateConfigurationUrl(): void
    {
        $this->actingAs( $this->getSuperUser() )->get( '/admin/router/gen-config/1' )->assertNotFound();
    }
}

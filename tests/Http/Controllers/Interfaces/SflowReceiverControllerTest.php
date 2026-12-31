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

namespace Tests\Http\Controllers\Interfaces;

use IXP\Models\SflowReceiver;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SflowReceiverControllerTest extends TestCase
{
    public function testWhatIsRefused(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $valid = [ 'virtual_interface_id' => '1', 'dst_ip' => '192.0.2.10', 'dst_port' => '6343' ];

        foreach( [
            [ 'virtual_interface_id', '' ], [ 'virtual_interface_id', '999' ],
            [ 'dst_ip', '' ], [ 'dst_ip', 'example.com' ], [ 'dst_ip', '192.0.2.0/24' ],
            [ 'dst_port', '' ], [ 'dst_port', '0' ], [ 'dst_port', '-1' ], [ 'dst_port', '65536' ],
        ] as [ $field, $value ] ) {
            $this->post( route( 'sflow-receiver@store' ), [ ...$valid, $field => $value ] )->assertSessionHasErrors( $field );
        }
        $this->assertSame( 0, SflowReceiver::count() );

        foreach( [ '1', '65535' ] as $port ) {
            $this->post( route( 'sflow-receiver@store' ), [ ...$valid, 'dst_port' => $port ] )->assertSessionHasNoErrors();
        }
        $this->assertSame( 2, SflowReceiver::count() );
    }

    /**
     * Browsers and proxies may not send a referer.
     *
     * @return array<string, array{0: string|null, 1: string, 2?: array}> referer, and the route it returns to
     */
    public static function refererProvider(): array
    {
        return [
            'none'              => [ null, 'virtual-interface@edit' ],
            'list'              => [ 'http://127.0.0.1:8000/admin/interfaces/sflow-receiver/list', 'sflow-receiver@list' ],
            'virtual interface' => [ 'http://127.0.0.1:8000/admin/interfaces/virtual/edit/1', 'virtual-interface@edit' ],
        ];
    }

    #[DataProvider( 'refererProvider' )]
    public function testDelete( ?string $referer, string $route ): void
    {
        $receiver = SflowReceiver::create( [ 'virtual_interface_id' => 1, 'dst_ip' => '192.0.2.10', 'dst_port' => 6343 ] );
        $other    = SflowReceiver::create( [ 'virtual_interface_id' => 1, 'dst_ip' => '192.0.2.11', 'dst_port' => 6343 ] );

        $this->actingAs( $this->getSuperUser() )
            ->delete( route( 'sflow-receiver@delete', $receiver ), [], $referer ? [ 'referer' => $referer ] : [] )
            ->assertRedirectToRoute( $route, $route === 'sflow-receiver@list' ? [] : [ 'vi' => 1 ] );
        $this->assertSame( [ $other->id ], SflowReceiver::pluck( 'id' )->all() );
    }
}

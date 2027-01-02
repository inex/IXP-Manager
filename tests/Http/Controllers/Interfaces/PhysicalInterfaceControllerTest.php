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

use IXP\Models\PhysicalInterface;
use Tests\TestCase;

class PhysicalInterfaceControllerTest extends TestCase
{
    /**
     * Browsers and proxies may not send a referer, so it can't be relied on to know where to return to.
     */
    public function testDeleteReturnsToWhereItCameFrom(): void
    {
        $this->actingAs( $this->getSuperUser() );

        foreach( [ [ null, 'virtual-interface@edit' ], [ route( 'physical-interface@list' ), 'physical-interface@list' ] ] as [ $referer, $route ] ) {
            $interface = PhysicalInterface::firstOrFail();
            $this->delete( route( 'physical-interface@delete', $interface ), [], $referer ? [ 'referer' => $referer ] : [] )
                ->assertRedirectToRoute( $route, $referer ? [] : [ 'vi' => $interface->virtualinterfaceid ] );
            $this->assertFalse( PhysicalInterface::whereKey( $interface->id )->exists() );
        }
    }
}

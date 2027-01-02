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

namespace Tests\Http\Controllers\Switches;

use IXP\Models\SwitchPort;
use Tests\TestCase;

class SwitchPortControllerTest extends TestCase
{
    /**
     * The dropdown of the list chooses a switch, and "All Switches" shows all of them again.
     */
    public function testListFilter(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $rows = fn( string $url ): int => preg_match_all( '#admin/switch-port/view/\d+"#', (string)$this->get( $url )->assertOk()->getContent() );
        $all  = SwitchPort::count();
        $one  = SwitchPort::whereSwitchid( 1 )->count();

        $this->assertSame( $all, $rows( '/admin/switch-port/list' ) );

        preg_match_all( '#"([^"]*switch-port/list\?[^"]*)"#', (string)$this->get( '/admin/switch-port/list' )->getContent(), $links );
        $first = html_entity_decode( $links[ 1 ][ 0 ] );
        $this->assertStringEndsWith( '=0', $first );
        $this->assertStringEndsWith( '=1', $chosen = html_entity_decode( array_values( preg_grep( '/=1$/', $links[ 1 ] ) )[ 0 ] ) );

        $this->assertSame( $one, $rows( $chosen ) );
        $this->assertSame( $one, $rows( '/admin/switch-port/list' ) );
        $this->assertSame( $all, $rows( $first ) );
        $this->assertSame( $one, $rows( '/admin/switch-port/list?switchid=1' ) );
    }
}

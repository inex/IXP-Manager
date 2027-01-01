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

namespace Tests\Http\Controllers\ConsoleServer;

use Dom\HTMLDocument;
use Tests\TestCase;

class ConsoleServerControllerTest extends TestCase
{
    /**
     * A new console server is active, unless that is unticked, also if the form is shown again because of a mistake.
     */
    public function testActiveByDefault(): void
    {
        $this->actingAs( $this->getSuperUser() );
        $create   = route( 'console-server@create' );
        $isActive = fn(): bool => (bool)HTMLDocument::createFromString( (string)$this->get( $create )->assertOk()->getContent(), LIBXML_NOERROR )
            ->querySelector( 'input[type="checkbox"][name="active"]' )?->hasAttribute( 'checked' );

        $this->assertTrue( $isActive() );

        foreach( [ [ 'hostname' => 'cs.example.com' ], [ 'hostname' => 'cs.example.com', 'active' => '1' ] ] as $withoutName ) {
            $this->from( $create )->post( route( 'console-server@store' ), $withoutName )->assertRedirect( $create )->assertSessionHasErrors( 'name' );
            $this->assertSame( isset( $withoutName[ 'active' ] ), $isActive() );
        }
    }
}

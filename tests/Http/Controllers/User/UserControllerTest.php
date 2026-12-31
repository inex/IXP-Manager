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

namespace Tests\Http\Controllers\User;

use Illuminate\Support\Facades\Mail;
use IXP\Mail\User\UserCreated;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    public function testWhoCanResendTheWelcomeEmail(): void
    {
        $imagine = $this->getCustUser( 'imcustuser' );
        $heanet  = $this->getCustUser( 'hecustuser' );

        foreach( [ [ 'imcustuser', $heanet, false ], [ 'imcustuser', $imagine, false ], [ 'imcustadmin', $heanet, false ], [ 'imcustadmin', $imagine, true ], [ 'travis', $heanet, true ] ] as [ $username, $to, $allowed ] ) {
            Mail::fake();
            $response = $this->actingAs( $this->getSuperUser( $username ) )->post( route( 'user@welcome-email', $to ) );
            $allowed ? $response->assertRedirectToRoute( 'user@list' ) : $response->assertNotFound();
            $allowed ? Mail::assertSent( UserCreated::class, 1 ) : Mail::assertNothingSent();
        }
    }
}

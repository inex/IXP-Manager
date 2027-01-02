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

namespace Tests\Http\Controllers\Customer;

use Illuminate\Support\Facades\Mail;
use IXP\Mail\Customer\WelcomeEmail;
use IXP\Models\Customer;
use IXP\Models\VirtualInterface;
use IXP\Models\VlanInterface;
use Tests\TestCase;

class WelcomeEmailTest extends TestCase
{
    private const array FORM = [
        'to' => 'noc@example.com', 'cc' => 'a@example.com, b@example.com', 'bcc' => '', 'subject' => 'Welcome & <b>hello</b>',
        'message' => "# Welcome\n\nSeán O'Example & Co: <https://www.example.com/>",
    ];

    /**
     * An email can be prepared before everything about the customer's connection is known.
     */
    public function testFormForEachCustomer(): void
    {
        $this->actingAs( $this->getSuperUser() );
        foreach( Customer::all() as $customer ) {
            $this->get( route( 'customer@welcome-email', $customer ) )->assertOk();
        }

        $customer = Customer::findOrFail( 5 );
        $vis      = VirtualInterface::where( 'custid', 5 )->pluck( 'id' );
        VlanInterface::whereIn( 'virtualinterfaceid', $vis )
            ->update( [ 'ipv4enabled' => true, 'ipv6enabled' => true, 'ipv4addressid' => null, 'ipv6addressid' => null ] );
        $this->get( route( 'customer@welcome-email', $customer ) )->assertOk()->assertSee( 'To be confirmed' );

        VirtualInterface::create( [ 'custid' => 5 ] ); // with no ports yet
        $this->get( route( 'customer@welcome-email', $customer ) )->assertOk();
    }

    public function testSend(): void
    {
        Mail::fake();
        $this->actingAs( $this->getSuperUser() )
            ->post( route( 'customer@send-welcome-email', 5 ), self::FORM )
            ->assertRedirectToRoute( 'customer@overview', 5 );

        $mail = Mail::sent( WelcomeEmail::class )->sole();
        $this->assertSame( [ 'noc@example.com' ], array_column( $mail->to, 'address' ) );
        $this->assertSame( [ 'a@example.com', 'b@example.com' ], array_column( $mail->cc, 'address' ) );
        $this->assertSame( [], $mail->bcc );
        $this->assertSame( self::FORM[ 'subject' ], $mail->subject );
        $this->assertSame( self::FORM[ 'message' ], $mail->userMarkdown );
        $mail->assertSeeInHtml( "Seán O'Example &amp; Co", false );
    }

    public function testWhatIsRefused(): void
    {
        Mail::fake();
        $this->actingAs( $this->getSuperUser() );
        foreach( [ [ 'to', '' ], [ 'to', 'x' ], [ 'to', 'a@example.com,x' ], [ 'cc', 'x' ], [ 'bcc', 'a@example.com;b@example.com' ], [ 'subject', '' ], [ 'message', '' ] ] as [ $field, $value ] ) {
            $this->post( route( 'customer@send-welcome-email', 5 ), [ ...self::FORM, $field => $value ] )->assertSessionHasErrors( $field );
        }

        $this->actingAs( $this->getCustAdminUser() )->post( route( 'customer@send-welcome-email', 5 ), self::FORM );
        Mail::assertNothingSent();
    }
}

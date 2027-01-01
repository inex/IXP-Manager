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

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * What many pages have in common: lookups, help, and the menu to jump to a customer.
 *
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class SharedScriptsTest extends DuskTestCase
{
    /**
     * AS numbers and prefixes are links that look them up.
     */
    public function testLookups(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $this->fakeResponses( $browser, [
                'api/v4/aut-num/25441'  => "aut-num: AS25441\nremarks: <b id=\"injected\">it's plain text</b>",
                'api/v4/aut-num/42'     => null,
                'api/v4/prefix-whois'   => "route: 192.0.2.0/24\ndescr: Example",
            ] );

            $browser->visit( '/admin/customer/list' )
                ->waitFor( 'a[href="#ixpm-asnumber-25441"]' )
                ->click( 'a[href="#ixpm-asnumber-25441"]' );
            $this->waitForDialog( $browser );
            $browser->waitForTextIn( self::DIALOG, 'aut-num: AS25441' )
                ->assertSeeIn( self::DIALOG, "it's plain text" )
                ->assertMissing( '#injected' )
                ->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );

            $browser->click( 'a[href="#ixpm-asnumber-42"]' )
                ->waitForTextIn( self::DIALOG, 'No information found for the requested AS' );
            $this->waitForDialog( $browser );
            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );

            $browser->script( "document.querySelector( 'main' ).insertAdjacentHTML( 'afterbegin', '<a href=\"#\" id=\"prefix\" data-ixp-prefix=\"192.0.2.0/24\">192.0.2.0/24</a>' );" );
            $browser->click( '#prefix' );
            $this->waitForDialog( $browser );
            $browser->waitForTextIn( self::DIALOG, 'route: 192.0.2.0/24' )
                ->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
        }, [ '/no-such-page' ] );
    }

    /**
     * The Help button of forms shows and hides the help of each field.
     */
    public function testHelpButton(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/infrastructure/create' )
                ->assertMissing( '.former-help-text' )
                ->click( '#help-btn' )
                ->waitFor( '.former-help-text' )
                ->click( '#help-btn' )
                ->waitUntilMissing( '.former-help-text' );
        } );
    }

    public function testJumpToCustomer(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->select( '#menu-select-customer', '5' )
                ->waitForLocation( '/admin/customer/overview/5' )
                ->assertSee( 'Imagine' );
        } );
    }

    /**
     * Dropdowns can be searched, and keep the order of their options.
     */
    public function testDropdown(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/interfaces/virtual/create' );
            $options  = fn(): array => $browser->script( "return [ ...document.querySelectorAll( '#custid option' ) ].map( o => o.value );" )[ 0 ];
            $dropdown = '#custid + .ts-wrapper';
            $before   = $options();

            $browser->click( "{$dropdown} .ts-control" )
                ->waitFor( "{$dropdown} .dropdown-input" )
                ->type( "{$dropdown} .dropdown-input", 'imag' )
                ->waitUntil( "[ ...document.querySelectorAll( '{$dropdown} .option' ) ].length === 1" )
                ->keys( "{$dropdown} .dropdown-input", '{enter}' )
                ->assertSelected( '#custid', '5' )
                ->assertSeeIn( "{$dropdown} .ts-control", 'Imagine' );
            $this->assertSame( $before, $options() );

            // chosen in the page itself, as a browser does when it fills in a form again
            $browser->select( '#custid', '2' )
                ->assertSeeIn( "{$dropdown} .ts-control", 'HEAnet' );
        } );
    }
}

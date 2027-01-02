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

use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use IXP\Models\Layer2Address;
use IXP\Models\VlanInterface;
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
                'api/v4/aut-num/2128'   => "Number  : 2128\nName    : Example <b id=\"injected\">& Sons</b>: IE\nClass:  : Unknown\nCountry : IE\n",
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

            $browser->click( 'a[href="#ixpm-asnumber-2128"]' )
                ->waitForTextIn( self::DIALOG, "AS number\n2128" );
            foreach( [ 'AS Number Lookup: AS2128', "AS name\nExample <b id=\"injected\">& Sons</b>: IE", "Class\nUnknown", "Country\nIE" ] as $text ) {
                $browser->assertSeeIn( self::DIALOG, $text );
            }
            $this->waitForDialog( $browser );
            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );

            // (not faked: the test data has no AS numbers)
            $browser->click( 'a[href="#ixpm-asnumber-1213"]' )
                ->waitForTextIn( self::DIALOG, 'The list of AS numbers is empty.' )
                ->assertSeeIn( self::DIALOG, 'AS Number Lookup: AS1213' );
            $this->waitForDialog( $browser );
            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );

            $browser->script( "document.querySelector( 'main' ).insertAdjacentHTML( 'afterbegin', '<a href=\"#\" id=\"prefix\" data-ixp-prefix=\"192.0.2.0/24\">192.0.2.0/24</a>' );" );
            $browser->click( '#prefix' );
            $this->waitForDialog( $browser );
            $browser->waitForTextIn( self::DIALOG, 'route: 192.0.2.0/24' )
                ->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
        }, [ '/no-such-page', '/api/v4/aut-num/1213' ] );
    }

    /**
     * What bgp.tools knows about a prefix is a list, and not the table in text that it answers with.
     */
    public function testPrefixLookup(): void
    {
        $header = "Warning: bgp.tools whois-server does not support CIDR lookup, using 1st IP instead\n"
            . 'AS      | IP               | BGP Prefix          | CC | Registry | Allocated  | AS Name';

        $this->browseAs( 'travis', function( Browser $browser ) use ( $header ): void {
            $this->fakeResponses( $browser, [
                'prefix-whois/192.0.2.0'    => "{$header}\n64496   | 192.0.2.0        | 192.0.2.0/23        | IE | RIPE     | 2010-01-01 | Example &amp; Sons",
                'prefix-whois/198.51.100.0' => "{$header}\n0       | 198.51.100.0     |                     |    | Unknown  | 0001-01-01 | ERR_AS_NAME_NOT_FOUND",
            ] );
            $browser->visit( '/admin/customer/list' )->waitFor( '#customer-list' );

            foreach( [
                '192.0.2.0/24'    => [ "Announced as\n192.0.2.0/23", "AS number\n64496", "AS name\nExample & Sons", "Country\nIE", "Registry\nRIPE", "Allocated\n2010-01-01" ],
                '198.51.100.0/24' => [ 'No route for this prefix was found.' ],
            ] as $prefix => $expected ) {
                $browser->script( "document.querySelector( 'main' ).insertAdjacentHTML( 'afterbegin', '<a href=\"#\" id=\"prefix\" data-ixp-prefix=\"{$prefix}\">{$prefix}</a>' );" );
                $browser->click( '#prefix' );
                $this->waitForDialog( $browser );
                $browser->waitForTextIn( self::DIALOG, $expected[ 0 ] )->assertSeeIn( self::DIALOG, $prefix );
                foreach( $expected as $text ) {
                    $browser->assertSeeIn( self::DIALOG, $text );
                }
                $browser->assertDontSeeIn( self::DIALOG, '|' )->assertDontSeeIn( self::DIALOG, 'Warning' )
                    ->press( 'Close' )->waitUntilMissing( self::DIALOG )
                    ->script( "document.querySelector( '#prefix' ).remove();" );
            }
        } );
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

    /**
     * Lists sort AS numbers, IP addresses and prefixes by their value, and not as text.
     */
    public function testListsSortByAsNumberAndAddress(): void
    {
        $asn     = fn( string $text ): string => sprintf( '%010d', (int)str_replace( 'AS', '', $text ) );
        $address = function( string $text ): string {
            [ $ip, $length ] = explode( '/', strtok( $text, "\n" ) ?: '' ) + [ '', '0' ];
            return $ip === '' ? '' : bin2hex( (string)inet_pton( $ip ) ) . sprintf( '%03d', (int)$length );
        };

        foreach( VlanInterface::orderBy( 'id' )->limit( 6 )->pluck( 'id' ) as $id ) {
            Layer2Address::create( [ 'vlan_interface_id' => $id, 'mac' => sprintf( '0200000000%02x', $id ) ] );
        }

        $this->browseAs( 'travis', function( Browser $browser ) use ( $asn, $address ): void {
            foreach( [
                [ '/switch/configuration', '#list-configuration', [ 'ASN' => $asn, 'IPv4' => $address, 'IPv6' => $address ] ],
                [ '/admin/customer/list', '#customer-list', [ 'AS' => $asn ] ],
                [ '/customer/details', '#customer-list', [ 'ASN' => $asn ] ],
                [ '/irrdb/customer/2/asn/4', '#irrdb-list', [ 'ASN' => $asn ] ],
                [ '/irrdb/customer/2/prefix/4', '#irrdb-list', [ 'Prefix' => $address ] ],
                [ '/admin/interfaces/vlan/list', 'table[data-ixp-list]', [ 'IPv4' => $address, 'IPv6' => $address ] ],
                [ '/admin/layer2-address/list', '#table-list', [ 'IPv4' => $address, 'IPv6' => $address ] ],
            ] as [ $url, $table, $columns ] ) {
                $browser->visit( $url )->waitFor( "{$table} tbody td" );

                foreach( $columns as $heading => $value ) {
                    $column = 1 + $browser->script( "return [ ...document.querySelectorAll( '{$table} thead th' ) ].findIndex( th => th.innerText.trim().startsWith( '{$heading}' ) );" )[ 0 ];
                    $this->assertGreaterThan( 0, $column, "{$url} has no {$heading}" );

                    $values = fn(): array => array_map( $value, $browser->script( "return [ ...document.querySelectorAll( '{$table} tbody td:nth-child({$column})' ) ].map( td => td.innerText.trim() );" )[ 0 ] );

                    $ascending = $descending = $values();
                    sort( $ascending, SORT_STRING );
                    rsort( $descending, SORT_STRING );
                    $this->assertGreaterThan( 2, count( array_unique( $ascending ) ), "{$url} {$heading} needs different values" );

                    // (one that the list is sorted by already starts with the other direction)
                    $seen = [];
                    foreach( [ 1, 2, 3 ] as $click ) {
                        $browser->click( "{$table} thead th:nth-child({$column})" )->pause( 200 );
                        $seen[] = $values();
                    }
                    $this->assertContains( $ascending, $seen, "{$url} {$heading} ascending" );
                    $this->assertContains( $descending, $seen, "{$url} {$heading} descending" );
                }
            }
        } );
    }

    /**
     * A list remembers what was searched for, but not when it is opened by a link that says what to show.
     */
    public function testLinksToListsForgetSearches(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $rows   = fn(): int => count( $browser->elements( '#customer-list tbody tr a[href*="/customer/overview/"]' ) );
            $search = '#customer-list_wrapper input[type="search"]';

            $browser->visit( '/admin/customer/list' )->waitFor( $search );
            $all = $rows();
            $browser->type( $search, 'heanet' )->pause( 700 );
            $this->assertLessThan( $all, $found = $rows() );

            // remembered
            $browser->visit( '/admin/customer/list' )->waitFor( $search )->assertInputValue( $search, 'heanet' );
            $this->assertSame( $found, $rows() );

            // not from the dashboard
            $browser->visit( '/admin/dashboard' )
                ->click( 'a[href*="/customer/list?"]' )
                ->waitFor( $search )
                ->assertInputValue( $search, '' )
                ->assertQueryStringMissing( 'reset' )
                ->assertQueryStringHas( 'type' );

            // and searches are remembered again after that
            $browser->type( $search, 'imagine' )->pause( 700 )->refresh()->waitFor( $search )->assertInputValue( $search, 'imagine' );
        } );
    }

    /**
     * The browser refuses a script that someone manages to put in a page.
     */
    public function testContentSecurityPolicy(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/admin/customer/list' )->waitFor( '#customer-list' );
            $browser->script( <<<'JS'
                document.addEventListener( 'securitypolicyviolation', ( { effectiveDirective } ) => ( window.refused ??= [] ).push( effectiveDirective ) );
                document.querySelector( 'main' ).insertAdjacentHTML( 'beforeend', '<img src="/no-such-page" onerror="window.scriptRan = 1"><button id="injected" onclick="window.scriptRan = 2">x</button>' );
                const script = document.createElement( 'script' );
                script.textContent = 'window.scriptRan = 3';
                document.body.append( script );
                JS );
            $browser->click( '#injected' )->waitUntil( '( window.refused ?? [] ).length >= 3' );
            $this->assertSame( [ null ], $browser->script( 'return window.scriptRan;' ) );
        }, [ 'Content Security Policy', '/no-such-page' ] );
    }

    /**
     * Pages are light or dark as the browser asks for, unless one was chosen in the My Account menu, which is then remembered.
     */
    public function testLightAndDarkMode(): void
    {
        foreach( [ 'travis', 'imcustadmin', 'imcustuser' ] as $username ) {
            $this->browseAs( $username, function( Browser $browser ): void {
                $prefers = fn( string $scheme ) => ( new ChromeDevToolsDriver( $browser->driver ) )
                    ->execute( 'Emulation.setEmulatedMedia', [ 'features' => [ [ 'name' => 'prefers-color-scheme', 'value' => $scheme ] ] ] );
                $choose  = fn( string $theme ) => $browser->click( '#my-account' )->waitFor( "[data-ixp-theme={$theme}]" )->click( "[data-ixp-theme={$theme}]" );
                $is      = function( string $theme, string $chosen ) use ( $browser ): void {
                    $browser->waitUntil( "document.documentElement.dataset.bsTheme === '{$theme}'" );
                    $this->assertSame( [ [ $chosen ] ], $browser->script( 'return [ ...document.querySelectorAll( "[data-ixp-theme][aria-pressed=true]" ) ].map( e => e.dataset.ixpTheme );' ) );
                };

                try {
                    $prefers( 'light' );
                    $browser->visit( '/profile' );
                    $is( 'light', 'auto' );
                    $prefers( 'dark' );         // without opening the page again
                    $is( 'dark', 'auto' );

                    $choose( 'light' );
                    $is( 'light', 'light' );
                    $browser->refresh();
                    $is( 'light', 'light' );

                    $choose( 'dark' );
                    $prefers( 'light' );
                    $is( 'dark', 'dark' );
                    $browser->refresh();
                    $is( 'dark', 'dark' );

                    $choose( 'auto' );
                    $is( 'light', 'auto' );
                } finally {
                    $browser->script( 'localStorage.removeItem( "ixp-theme" );' );
                    $prefers( '' );
                }
            } );
        }
    }
}

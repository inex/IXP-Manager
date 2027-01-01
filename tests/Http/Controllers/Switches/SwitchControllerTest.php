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

use Dom\HTMLDocument;
use IXP\Models\PhysicalInterface;
use Tests\TestCase;

class SwitchControllerTest extends TestCase
{
    /**
     * Every choice in the dropdowns of the switch configuration page works, and "Clear" and the "All ..." ones undo it.
     */
    public function testConfigurationFilters(): void
    {
        $this->actingAs( $this->getSuperUser() );

        // a speed that is only a rate limit, and not one that ports can have
        PhysicalInterface::whereId( 3 )->update( [ 'rate_limit' => 500 ] );

        $everything = $this->configuration( '/switch/configuration' );
        $this->assertSame( [ 'All Infrastructures', 'All VLANs', 'All Facilities', 'All switches', 'All speeds' ], $everything[ 'chosen' ] );

        $narrower = 0;
        foreach( $everything[ 'menus' ] as $menu => $choices ) {
            $all = array_shift( $choices );
            $this->assertNotEmpty( $choices );

            foreach( $choices as $name => $url ) {
                $page = $this->configuration( $url );
                $this->assertSame( $name, $page[ 'chosen' ][ $menu ], $url );
                $this->assertSame( $page[ 'rows' ], $this->configuration( '/switch/configuration' )[ 'rows' ], "{$url} is remembered" );
                $narrower += (int)( $page[ 'rows' ] < $everything[ 'rows' ] );

                $this->assertSame( $everything, $this->configuration( $all ), "{$all} after {$url}" );
            }
        }
        $this->assertGreaterThan( 5, $narrower );

        // several at once, and then "Clear"
        foreach( [ 0, 1, 2, 4 ] as $menu ) {
            $this->configuration( array_values( $everything[ 'menus' ][ $menu ] )[ 1 ] );
        }
        $this->assertSame( [], array_intersect( $everything[ 'chosen' ], array_diff_key( $this->configuration( '/switch/configuration' )[ 'chosen' ], [ 3 => '' ] ) ) );
        $this->assertSame( $everything, $this->configuration( $everything[ 'clear' ] ) );

        // one that does not exist
        $this->assertSame( $everything, $this->configuration( '/switch/configuration?infra=99999' ) );
    }

    /**
     * @return array{chosen: list<string>, menus: list<array<string, string>>, clear: string, rows: int}
     */
    private function configuration( string $url ): array
    {
        $page = HTMLDocument::createFromString( (string)$this->get( $url )->assertOk()->getContent(), LIBXML_NOERROR );
        $text = fn( $element ): string => trim( (string)$element->textContent );
        $found = [ 'chosen' => [], 'menus' => [], 'clear' => '', 'rows' => $page->querySelectorAll( '#list-configuration tbody tr' )->length ];

        foreach( $page->querySelectorAll( '.dropdown-menu.scrollable-dropdown' ) as $menu ) {
            $choices = [];
            foreach( $menu->querySelectorAll( 'a[href*="switch/configuration?"]' ) as $link ) {
                $choices[ $text( $link ) ] = $link->getAttribute( 'href' );
            }
            if( $choices ) {
                $found[ 'menus' ][]  = $choices;
                $found[ 'chosen' ][] = $text( $menu->previousElementSibling );
            }
        }

        foreach( $page->querySelectorAll( 'a.btn[href*="switch/configuration?"]' ) as $link ) {
            $found[ 'clear' ] = $link->getAttribute( 'href' );
        }

        return $found;
    }
}

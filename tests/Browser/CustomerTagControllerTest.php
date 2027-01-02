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

use IXP\Models\Customer;
use IXP\Models\CustomerTag;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

class CustomerTagControllerTest extends DuskTestCase
{
    use FillsForms;

    public function testAddEditAndDelete(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $others = $this->rows( CustomerTag::class );

            $browser->visit( '/admin/customer-tag/create' );
            $this->assertFormShows( $browser, [ 'tag' => '', 'display_as' => '', 'description' => '', 'internal_only' => false ] );

            // the tag is copied, but does not replace what was entered
            $browser->type( 'tag', 'Test-Tag1' )
                ->click( '#description' )
                ->assertInputValue( 'display_as', 'Test-Tag1' );

            // refused: what was entered is kept
            $values = [ 'display_as' => 'Gold & <b>"shiny"</b>', 'description' => "Two\nlines: <i>Seán's</i>", 'internal_only' => true ];
            $this->fillForm( $browser, $values );
            $browser->press( 'Create' )
                ->waitForText( 'The tag has already been taken.' );
            $this->assertFormShows( $browser, $values );
            $this->assertSame( $others, $this->rows( CustomerTag::class ) );

            $browser->type( 'tag', '100Mb Gold-Tag!' )
                ->press( 'Create' )
                ->waitForText( 'Customer Tag created.' )
                ->assertSee( 'Gold & <b>"shiny"</b>' );
            $tag = CustomerTag::orderByDesc( 'id' )->firstOrFail();
            $this->assertRowMatches( [ 'tag' => '100mbgold-tag', ...$values ], $tag );

            // save changes, and then save it without changes
            foreach( [ [ 'tag' => '100mbgold-tag', ...$values ], [ 'tag' => 'silver', 'display_as' => 'Silver', 'description' => '', 'internal_only' => false ] ] as $expected ) {
                $this->edit( $browser, $tag );
                $this->fillForm( $browser, $expected );
                $this->save( $browser );
                $this->assertRowMatches( $expected, $tag );
                $row = $this->rowWithoutTimestamp( $tag );

                $this->edit( $browser, $tag );
                $this->assertFormShows( $browser, $expected );
                $this->save( $browser );
                $this->assertSame( $row, $this->rowWithoutTimestamp( $tag->refresh() ) );
            }

            // deleting it removes it from its customers, but not their other tags
            Customer::findOrFail( 5 )->tags()->sync( [ 1, $tag->id ] );
            $browser->visit( '/admin/customer-tag/list' )
                ->waitFor( '#table-list_wrapper' )
                ->click( "#d2f-list-delete-{$tag->id}" );
            $this->waitForModal( $browser, '.bootbox' );
            $browser->assertSeeIn( '.bootbox', 'This tag will be removed from all customers tagged with it.' )
                ->press( 'Delete' )
                ->waitForText( 'Customer Tag deleted.' );
            $this->assertTags( [ 1 ], 5 );
            $this->assertSame( $others, $this->rows( CustomerTag::class ) );
        } );
    }

    public function testTagACustomer(): void
    {
        Customer::findOrFail( 2 )->tags()->sync( [ 1 ] );

        $this->browseAs( 'travis', function( Browser $browser ): void {
            $customers = $this->rows( Customer::class );
            $link      = "a.btn[href$='/admin/customer-tag/cust/5']";

            $browser->visit( '/admin/customer/overview/5' );
            foreach( [ [ [ 1, 2 ], [] ], [ [], [ 1 ] ], [ [], [] ], [ [], [ 2 ] ] ] as $i => [ $tick, $untick ] ) {
                $was = Customer::findOrFail( 5 )->tags()->pluck( 'cust_tag.id' )->sort()->values()->all();

                $browser->click( $link )
                    ->waitFor( '#tag_1' );
                $this->assertSame( $was, $browser->script( "return Array.from( document.querySelectorAll( 'input[name=\"tags[]\"]:checked' ), e => Number( e.value ) );" )[ 0 ] );
                foreach( $tick as $id ) {
                    $browser->check( "#tag_{$id}" );
                }
                foreach( $untick as $id ) {
                    $browser->uncheck( "#tag_{$id}" );
                }
                $browser->press( 'Save Changes' )
                    ->waitForText( 'Tags updated.' )
                    ->assertPathIs( '/admin/customer/overview/5' );
                $this->assertTags( [ [ 1, 2 ], [ 2 ], [ 2 ], [] ][ $i ], 5 );
                in_array( 2, $was, true ) && $i < 3 ? $browser->assertSee( 'Test Tag2' ) : null;
            }

            $this->assertTags( [ 1 ], 2 );
            $this->assertSame( $customers, $this->rows( Customer::class ) );
        } );
    }

    private function edit( Browser $browser, CustomerTag $tag ): void
    {
        $browser->visit( "/admin/customer-tag/edit/{$tag->id}" );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save Changes' )
            ->waitForText( 'Customer Tag updated.' );
    }

    private function assertTags( array $tags, int $customer ): void
    {
        $this->assertSame( $tags, Customer::findOrFail( $customer )->tags()->pluck( 'cust_tag.id' )->sort()->values()->all() );
    }
}

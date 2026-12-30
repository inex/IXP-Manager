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

namespace Tests\Trait;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laravel\Dusk\Browser;

/**
 * Helpers for Dusk tests that check every element of a form against the database.
 *
 * Fields are given as name => value. The kind of each element (text, date, dropdown, checkbox, radio buttons)
 * is found from the page. Checkboxes take true or false; use '' to clear any other optional element.
 */
trait FillsForms
{
    /**
     * @param array<string, string|int|bool> $fields
     */
    protected function fillForm( Browser $browser, array $fields ): void
    {
        foreach( $fields as $name => $value ) {
            match( $this->elementType( $browser, $name ) ) {
                'checkbox' => $value ? $browser->check( $name ) : $browser->uncheck( $name ),
                'radio'    => $browser->radio( $name, (string) $value ),
                'select'   => $browser->select( $name, (string) $value ),
                // the way a date is typed depends on the language of the browser, so set it instead
                'date'     => $browser->value( "input[name=\"{$name}\"]", (string) $value ),
                default    => $value === '' ? $browser->clear( $name ) : $browser->type( $name, (string) $value ),
            };
        }

        $this->assertFormShows( $browser, $fields );
    }

    /**
     * Check what each element of the form shows.
     *
     * @param array<string, string|int|bool> $fields
     */
    protected function assertFormShows( Browser $browser, array $fields ): void
    {
        foreach( $fields as $name => $value ) {
            $type   = $this->elementType( $browser, $name );
            $actual = match( $type ) {
                'checkbox' => $this->elementProperty( $browser, $name, 'checked' ),
                'radio'    => $browser->script( "return document.querySelector( 'input[name=\"{$name}\"]:checked' )?.value ?? '';" )[ 0 ],
                default    => str_replace( "\r\n", "\n", (string) $this->elementProperty( $browser, $name, 'value' ) ),
            };

            $this->assertSame( $type === 'checkbox' ? (bool) $value : (string) $value, $actual, "The form's {$name} element" );
        }
    }

    /**
     * Check the columns of a database row. Elements that were left or made empty are stored as null.
     *
     * @param array<string, string|int|bool> $fields column => value
     */
    protected function assertRowMatches( array $fields, Model $model ): void
    {
        $row = $model->refresh()->getAttributes();

        foreach( $fields as $column => $value ) {
            $this->assertArrayHasKey( $column, $row );
            $expected = match( true ) {
                is_bool( $value ) => (int) $value,
                $value === ''     => null,
                default           => $value,
            };
            $actual = is_string( $row[ $column ] ) ? str_replace( "\r\n", "\n", $row[ $column ] ) : $row[ $column ];

            $expected === null
                ? $this->assertNull( $actual, "Column {$column}" )
                : $this->assertSame( (string) $expected, (string) $actual, "Column {$column}" );
        }
    }

    /**
     * All rows of a model, to check that an action changes only what it should.
     *
     * @param class-string<Model> $class
     * @param int|null            $except the ID of a row to leave out
     * @return array<int, array<string, mixed>>
     */
    protected function rows( string $class, ?int $except = null ): array
    {
        return $class::query()->orderBy( 'id' )->get()
            ->reject( fn( Model $model ): bool => $model->getKey() === $except )
            ->mapWithKeys( fn( Model $model ): array => [ $model->getKey() => $this->rowWithoutTimestamp( $model ) ] )
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rowWithoutTimestamp( Model $model ): array
    {
        return array_diff_key( $model->getAttributes(), [ 'updated_at' => true ] );
    }

    private function elementType( Browser $browser, string $name ): string
    {
        $type = $browser->script( "const e = document.querySelector( ':is( input, select, textarea )[name=\"{$name}\"]:not( [type=\"hidden\"] )' );"
            . "return e && ( e.tagName === 'INPUT' ? e.type : e.tagName.toLowerCase() );" )[ 0 ];

        return $type ?? throw new InvalidArgumentException( "There is no form element named {$name} on this page" );
    }

    private function elementProperty( Browser $browser, string $name, string $property ): mixed
    {
        return $browser->script( "return document.querySelector( ':is( input, select, textarea )[name=\"{$name}\"]:not( [type=\"hidden\"] )' ).{$property};" )[ 0 ];
    }
}

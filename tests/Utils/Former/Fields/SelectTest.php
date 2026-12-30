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

namespace Tests\Utils\Former\Fields;

use DOMDocument;
use DOMElement;
use Former\Facades\Former;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SelectTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // fields can only be made within a form
        (string) Former::open();
    }

    /**
     * @return array<string, array{mixed, string}> the field's value => the option which must be selected
     */
    public static function values(): array
    {
        return [
            'null'                    => [ null, '' ],
            'empty string'            => [ '', '' ],
            'not an option'           => [ 'gone', '' ],
            'zero, not an option'     => [ '0', '' ],
            'an option'               => [ 'b', 'b' ],
            'a numeric option'        => [ 7, '7' ],
            'a numeric option, text'  => [ '7', '7' ],
        ];
    }

    #[DataProvider( 'values' )]
    public function testExactlyOneOptionIsSelected( mixed $value, string $selected ): void
    {
        Former::populate( [ 'field' => $value ] );

        $html = (string) Former::select( 'field' )
            ->options( [ 'a' => 'A', 'b' => 'B', 7 => 'Seven' ] )
            ->placeholder( 'Choose' );

        $this->assertSame( [ $selected ], $this->selectedOptions( $html ) );
    }

    public function testOptionInGroupIsSelected(): void
    {
        Former::populate( [ 'field' => 'b' ] );

        $html = (string) Former::select( 'field' )
            ->options( [ 'Group' => [ 'a' => 'A', 'b' => 'B' ] ] )
            ->placeholder( 'Choose' );

        $this->assertNotContains( '', $this->selectedOptions( $html ) );
    }

    /**
     * Without a placeholder there is nothing else to select.
     */
    public function testNoPlaceholder(): void
    {
        Former::populate( [ 'field' => 'gone' ] );

        $this->assertSame( [], $this->selectedOptions( (string) Former::select( 'field' )->options( [ 'a' => 'A' ] ) ) );
    }

    /**
     * @return list<string>
     */
    private function selectedOptions( string $html ): array
    {
        $document = new DOMDocument();
        $document->loadHTML( $html );

        return collect( $document->getElementsByTagName( 'option' ) )
            ->filter( fn( DOMElement $option ): bool => $option->hasAttribute( 'selected' ) )
            ->map( fn( DOMElement $option ): string => $option->getAttribute( 'value' ) )
            ->values()->all();
    }
}

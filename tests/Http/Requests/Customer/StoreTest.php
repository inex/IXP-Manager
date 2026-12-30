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

namespace Tests\Http\Requests\Customer;

use Illuminate\Validation\ValidationException;
use IXP\Http\Requests\Customer\Store;
use IXP\Models\Customer;
use Tests\Http\Requests\Trait\UsesFormRequest;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use UsesFormRequest;

    public function testRejectsSpecialCharsInShortName(): void
    {
        $data = [
            'name' => 'Test Customer',
            'type' => (string) Customer::TYPE_ASSOCIATE,
            'shortname' => '_short',
            'datejoin' => '01/01/2025',
            'status' => (string) Customer::STATUS_NORMAL,
            'abbreviatedName' => 'Test',
        ];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The shortname format is invalid');
        $this->resolveFormRequest(Store::class, 'customer@store', [], $data, $this->getSuperUser());
    }

    public function testShortNameMustHaveAlphaNumericOnly(): void
    {
        $data = [
            'name' => 'Test Customer',
            'type' => (string) Customer::TYPE_ASSOCIATE,
            'shortname' => 'short',
            'datejoin' => '01/01/2025',
            'status' => (string) Customer::STATUS_NORMAL,
            'abbreviatedName' => 'Test',
        ];

        $request = $this->resolveFormRequest(Store::class, 'customer@store', [], $data, $this->getSuperUser());
        $this->assertSame( 'short', $request->validated()[ 'shortname' ] );
    }

    /**
     * Every field of the form is validated under the name that the form uses.
     */
    public function testRejectsInvalidDateLeftAndMd5Support(): void
    {
        $data = [
            'name' => 'Test Customer',
            'type' => (string) Customer::TYPE_ASSOCIATE,
            'shortname' => 'short',
            'datejoin' => '2025-01-01',
            'dateleave' => 'not a date',
            'status' => (string) Customer::STATUS_NORMAL,
            'MD5Support' => 'SOMETIMES',
            'abbreviatedName' => 'Test',
        ];

        try {
            $this->resolveFormRequest(Store::class, 'customer@store', [], $data, $this->getSuperUser());
            $this->fail( 'Invalid data was accepted' );
        } catch( ValidationException $e ) {
            $this->assertSame( [ 'dateleave', 'MD5Support' ], array_keys( $e->errors() ) );
        }
    }
}

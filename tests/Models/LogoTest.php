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

namespace Tests\Models;

use IXP\Models\Customer;
use IXP\Models\Logo;
use Tests\TestCase;

class LogoTest extends TestCase
{
    /**
     * Test Customer-Logo relation definition both ways
     */
    public function testRelations(): void
    {
        $customer = new Customer();
        $customer->name = "IXINC";
        $customer->save();

        $logo = new Logo();
        $logo->customer_id = $customer->id;
        $logo->save();

        $this->assertEquals($customer->id, $logo->customer->id);
        $this->assertEquals($logo->id, $customer->logo->id);
    }

    /**
     * Test the methods which operate on the stored state
     */
    public function testHelpers(): void
    {
        // yeah stored names contain customer id now, but it's immaterial to this test which is about sharding
        $logo = new Logo();
        $logo->stored_name = bin2hex(random_bytes(20)) . '.png';

        $dir1 = $logo->stored_name[0];
        $dir2 = $logo->stored_name[1];
        // relative sharded path, used for filesystem or web access
        $this->assertEquals( $dir1 . '/' . $dir2 . '/' . $logo->stored_name, $logo->shardedPath() );

        // absolute filesystem path
        $this->assertEquals(public_path() . '/logos/' . $dir1 . '/' . $dir2 . '/' . $logo->stored_name, $logo->fullPath());
    }

    /**
     * Cover log subject generation for Observable
     */
    public function testLogSubject(): void
    {
        $customer = new Customer();
        $customer->name = "IXINC";
        $customer->save();

        $logo = new Logo();
        $logo->customer()->associate( $customer );
        $logo->save();

        $this->assertEquals(
            sprintf("Logo [id:{$logo->id}] belonging to %s [id:{$customer->id}] 'IXINC'", ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ),
            Logo::logSubject( $logo )
        );
    }
}
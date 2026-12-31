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

namespace Tests\Providers;

use Illuminate\Cache\Events\RetrievingKey;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class IxpServiceProviderTest extends TestCase
{
    /**
     * The list of customers for the superuser's menu is only read once for a page, however many templates it includes.
     */
    public function testCustomersForMenuAreReadOnce(): void
    {
        $reads = 0;
        Event::listen( RetrievingKey::class, function( RetrievingKey $event ) use ( &$reads ): void {
            $reads += $event->key === 'admin_home_customers' ? 1 : 0;
        } );

        $this->actingAs( $this->getSuperUser() );

        $this->assertSame( '1', trim( Blade::render(
            "@include( 'layouts/footer-custom' ) @include( 'layouts/footer-custom' ) {{ count( \$dd_customer_id_name ) > 1 }}"
        ) ) );
        $this->assertSame( 1, $reads );
    }
}

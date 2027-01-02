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

namespace Tests\Console\Commands\Upgrade;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResetMysqlViewsTest extends TestCase
{
    private const array VIEWS = [ 'view_cust_current_active', 'view_switch_details_by_custid', 'view_vlaninterface_details_by_custid' ];

    private const string TRIGGER = 'bgp_sessions_update';

    /**
     * The command replaces the views and the trigger, whether or not they are there already.
     */
    public function testViewsAndTriggerAreCreated(): void
    {
        foreach( self::VIEWS as $view ) {
            DB::statement( "DROP VIEW IF EXISTS {$view}" );
        }
        DB::unprepared( 'DROP TRIGGER IF EXISTS ' . self::TRIGGER );
        $this->assertSame( [], $this->views() );
        $this->assertSame( [], $this->triggers() );

        for( $i = 0; $i < 2; $i++ ) {
            $this->artisan( 'update:reset-mysql-views' )->assertExitCode( 0 );

            $this->assertSame( self::VIEWS, $this->views() );
            $this->assertSame( [ self::TRIGGER ], $this->triggers() );
        }

        // each can be read, and has data
        foreach( self::VIEWS as $view ) {
            $this->assertGreaterThan( 0, DB::table( $view )->count(), $view );
        }
    }

    /**
     * @return array<string>
     */
    private function views(): array
    {
        return DB::table( 'information_schema.VIEWS' )->where( 'TABLE_SCHEMA', DB::getDatabaseName() )
            ->whereIn( 'TABLE_NAME', self::VIEWS )->orderBy( 'TABLE_NAME' )->pluck( 'TABLE_NAME' )->all();
    }

    /**
     * @return array<string>
     */
    private function triggers(): array
    {
        return DB::table( 'information_schema.TRIGGERS' )->where( 'TRIGGER_SCHEMA', DB::getDatabaseName() )
            ->where( 'TRIGGER_NAME', self::TRIGGER )->pluck( 'TRIGGER_NAME' )->all();
    }
}

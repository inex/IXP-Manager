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

namespace Tests;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use IXP\Models\Switcher;

/**
 * Pages for the browser tests whose own routes need devices that the tests do not have.
 *
 * Only the web server that the tests start has these: see tests/server.php.
 */
class TestingRoutesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // SwitchPortController::snmpPoll(), with the ports of the database in place of what a switch answers
        Route::middleware( [ 'web', 'auth' ] )->get( 'testing/switch-port/snmp-poll/{switch}', fn( Switcher $switch ): View => view( 'switch-port/snmp-poll', [
            'switches' => Switcher::orderBy( 'name' )->get()->keyBy( 'id' ),
            's'        => $switch,
            'ports'    => $switch->switchPorts->map( fn( $port ): array => [ 'port' => $port, 'bullet' => false ] )->all(),
        ] ) );
    }
}

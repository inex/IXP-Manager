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

use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Tests\TestingConfigServiceProvider;
use Tests\TestingRoutesServiceProvider;
use Tests\TestingStorageServiceProvider;

/*
 * Router script for the web server the Dusk tests run (see Tests\Trait\ServesApplication).
 *
 * Laravel accepts a request without a CSRF token if the Sec-Fetch-Site header says it is from the same origin.
 * Browsers send that header to HTTPS sites and to localhost, but not to other HTTP sites, where the token is
 * still needed. Ignore the header, so that the tests notice a form or AJAX request that has lost its token.
 */
unset( $_SERVER[ 'HTTP_SEC_FETCH_SITE' ] );

require_once __DIR__ . '/../vendor/autoload.php';

// keep uploaded documents out of the installation's real storage, use the configuration a test asks for, and add pages that
// would need real devices
RegisterProviders::merge( [ TestingStorageServiceProvider::class, TestingConfigServiceProvider::class, TestingRoutesServiceProvider::class ] );

return require __DIR__ . '/../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';

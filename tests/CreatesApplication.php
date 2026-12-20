<?php
/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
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

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Console\Kernel;

/**
 * CreatesApplication
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication(): Application
    {
        date_default_timezone_set('Europe/Dublin');

        if( !defined('LARAVEL_START') ) {
            define( 'LARAVEL_START', microtime(true ) );
        }

        $app = require __DIR__ . '/../bootstrap/app.php';

        // Allow tests to hook into the configuration loading process
        if ( method_exists( $this, 'postBootstrapLoadConfigurationHook' ) ) {
            $app->afterBootstrapping( LoadConfiguration::class, function( Application $app ) {
                $this->postBootstrapLoadConfigurationHook( $app );
            } );
        }

        $app->make( Kernel::class )->bootstrap();

        // Tests refresh (wipe) the database, so refuse to run in anything but the CI test environment
        // (.env.testing, created from .env.ci by tests/bootstrap.php). This runs before RefreshDatabase.
        if( !env( 'IXP_PHPUNIT_RUNNING', false ) ) {
            throw new \RuntimeException(
                'Refusing to run tests outside the CI test environment. Run them through phpunit with phpunit.xml. '
                . 'See https://docs.ixpmanager.org/latest/dev/ci/'
            );
        }

        Hash::setRounds( 4 );

        return $app;
    }
}

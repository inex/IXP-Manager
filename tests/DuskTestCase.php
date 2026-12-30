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

use Database\Seeders\Tests\CiTestDataSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\TestCase as BaseTestCase;

use Facebook\WebDriver\Chrome\ChromeOptions;

use Facebook\WebDriver\Remote\{
    DesiredCapabilities,
    RemoteWebDriver,
};
use Dotenv\Dotenv;
use Laravel\Dusk\OperatingSystem;
use PHPUnit\Framework\Attributes\BeforeClass;
use Tests\Trait\ServesApplication;

/**
 * DuskTestCase
 *
 * These tests are isolated from eachother using the DatabaseTruncation trait which
 * truncates all tables after each test, and then re-seeding with the CiTestDataSeeder.
 *
 * DatabaseTruncation is used over RefreshDatabase as in these tests Laravel is run by
 * the artisan serve command, in a separate process (see ServesApplication). Hence we are
 * not in a position to wrap calls in a database transaction.
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @author     Thomas Kerin <thomas@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Signal that DuskTests have run and the database is dirty.
     * Between Dusk test cases we truncate. However the last Dusk test leaves state in the database, and
     * migrations are trusted to have been run. In some scenarios this polluted state can affect subsequent tests.
     * See TestCase setUpBeforeClass for corresponding migration state reset.
     *   TestCase -> DuskTestCase - truncates
     *   DuskTest -> DuskTestCase - truncates
     *   DuskTest -> TestCase     - needs to reset DB state
     * SetupWizardTest needs something similar due to need for empty tables if further issues come up.
     */
    public static bool $leftDirtyDatabase = false;

    use CreatesApplication;
    use DatabaseTruncation;
    use ServesApplication;

    protected $seed = true;
    protected $seeder = CiTestDataSeeder::class;

    /**
     * Prepare for Dusk test execution.
     *
     * @return void
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if( !self::isChromeDriverInstalled() ) {
            static::markTestSkipped( 'Dusk tests need ChromeDriver. Install it with: php artisan dusk:chrome-driver --detect' );
        }

        // The browser talks to a server which the tests start in the testing environment. Like all other
        // tests, it uses .env.testing (which tests/bootstrap.php creates from .env.ci), never .env.
        $envFile = dirname( __DIR__ ) . '/.env.testing';
        $env     = Dotenv::parse( (string) file_get_contents( $envFile ) );

        static::startApplicationServer( (string) $env[ 'APP_URL' ], $envFile );

        self::$leftDirtyDatabase = true;

        static::startChromeDriver([
            '--port=9515'
        ]);
    }

    /**
     * Create the RemoteWebDriver instance.
     *
     * @return RemoteWebDriver
     */
    #[\Override]
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu',
            '--headless',
            '--lang=en-GB',
            '--window-size=1600,1200',
        ]);

        return RemoteWebDriver::create(
            'http://localhost:9515', DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Is the ChromeDriver binary for this machine in the place `artisan dusk:chrome-driver` installs it?
     */
    private static function isChromeDriverInstalled(): bool
    {
        $suffix = OperatingSystem::onWindows() ? '.exe' : '';

        return is_file( dirname( __DIR__ ) . '/vendor/laravel/dusk/bin/chromedriver-' . OperatingSystem::id() . $suffix );
    }
}

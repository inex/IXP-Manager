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

use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\Chrome\ChromeOptions;

use Facebook\WebDriver\Remote\{
    DesiredCapabilities,
    RemoteWebDriver,
};
use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use IXP\Models\User;
use Laravel\Dusk\Browser;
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
 * a web server in a separate process (see ServesApplication). Hence we are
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

    /** The dialog that asks a question or shows a message, and its parts: see waitForDialog(). */
    protected const string DIALOG = '.ixp-dialog';

    protected const string DIALOG_ACCEPT = '.ixp-dialog-accept';

    protected const string DIALOG_CANCEL = '.ixp-dialog-cancel';

    protected const string DIALOG_INPUT = '.ixp-dialog-input';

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

        static::startApplicationServer( (string) $env[ 'APP_URL' ] );

        self::$leftDirtyDatabase = true;

        static::startChromeDriver([
            '--port=9515',
        ]);
    }

    /**
     * Create the RemoteWebDriver instance.
     *
     * To watch a test, set DUSK_SLOW to the number of milliseconds to wait before each action, e.g. DUSK_SLOW=500.
     *
     * @return RemoteWebDriver
     */
    #[\Override]
    protected function driver(): RemoteWebDriver
    {
        $slow    = (int) getenv( 'DUSK_SLOW' ) > 0;
        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu',
            ...( $slow ? [] : [ '--headless' ] ),
            '--lang=en-GB',
            '--window-size=1600,1200',
        ]);

        $driver = $slow ? SlowWebDriver::class : RemoteWebDriver::class;

        return $driver::create(
            'http://localhost:9515', DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Change configuration that is in files rather than in .env, for the web server, until the end of the test.
     *
     * @param array<string, mixed> $config e.g. [ 'contact_group.types' => [ 'ROLE' => 'Role' ] ]
     */
    protected function overrideServerConfig( array $config ): void
    {
        File::ensureDirectoryExists( dirname( TestingConfigServiceProvider::file() ) );
        File::put( TestingConfigServiceProvider::file(), json_encode( $config, JSON_THROW_ON_ERROR ) );

        $this->beforeApplicationDestroyed( fn() => File::delete( TestingConfigServiceProvider::file() ) );
    }

    /**
     * Run a browser test as a logged in user, and fail if any page it visited had a JavaScript error.
     *
     * Failed requests (HTTP 4xx and 5xx, including AJAX) count as errors, as the browser logs them too.
     *
     * @param string                   $username       a seeded CI user, e.g. travis (superuser) or imcustuser
     * @param \Closure(Browser): void  $test
     * @param list<string>             $expectedErrors parts of browser log messages that this test causes deliberately
     */
    protected function browseAs( string $username, \Closure $test, array $expectedErrors = [] ): void
    {
        $dashboard = User::whereUsername( $username )->firstOrFail()->isSuperUser() ? '/admin/dashboard' : '/dashboard';

        $this->browse( function( Browser $browser ) use ( $username, $test, $expectedErrors, $dashboard ): void {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', $username )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( $dashboard );

            $test( $browser );

            $errors = collect( $browser->driver->manage()->getLog( 'browser' ) )
                ->where( 'level', 'SEVERE' )
                ->pluck( 'message' )
                ->reject( fn( string $message ): bool => Str::contains( $message, [ '/favicon.ico', ...$expectedErrors ] ) ); // (a browser asks for the icon by itself)

            $this->assertEmpty( $errors, "The browser logged errors:\n" . $errors->implode( "\n" ) );
        } );
    }

    /**
     * Give prepared answers to requests that a page makes in the background, on every page from now on.
     *
     * This is for what depends on services elsewhere, such as PeeringDB and whois. It works for any way of making requests.
     *
     * @param array<string, string|array|null> $answers keyed by a part of the URL. An array is sent as JSON, and for null
     *                                                  the request fails.
     */
    protected function fakeResponses( Browser $browser, array $answers ): void
    {
        $urls = array_map( fn( string|array|null $answer ): string|array => match( true ) {
            $answer === null    => '/no-such-page',
            is_array( $answer ) => [ 'application/json', json_encode( $answer, JSON_THROW_ON_ERROR ) ],
            default             => [ 'text/plain', $answer ],
        }, $answers );

        $script = 'const answers = ' . json_encode( $urls, JSON_THROW_ON_ERROR ) . ';' . <<<'JS'
            const answer = url => answers[ Object.keys( answers ).find( part => String( url ).includes( part ) ) ];
            const open   = XMLHttpRequest.prototype.open;  // (for uploads, which can only be made to fail)
            XMLHttpRequest.prototype.open = function( method, url, ...rest ) {
                return answer( url ) ? open.call( this, 'GET', '/no-such-page', ...rest ) : open.call( this, method, url, ...rest );
            };
            const original = window.fetch;
            window.fetch = async( url, options ) => {
                const fake = answer( url.url ?? url );
                return Array.isArray( fake ) ? new Response( fake[ 1 ], { headers: { 'Content-Type': fake[ 0 ] } } ) : original( fake ?? url, fake ? {} : options );
            };
            JS;

        new ChromeDevToolsDriver( $browser->driver )->execute( 'Page.addScriptToEvaluateOnNewDocument', [ 'source' => "{ {$script} }" ] );
    }

    /**
     * Wait for a modal to open and finish its animation, as clicks can miss a moving target.
     */
    protected function waitForModal( Browser $browser, string $selector ): void
    {
        $browser->waitFor( $selector )
            ->waitUntil( "getComputedStyle( document.querySelector( '{$selector}.show' ) ).opacity === '1'"
                . " && [ 'none', 'matrix(1, 0, 0, 1, 0, 0)' ].includes( getComputedStyle( document.querySelector( '{$selector} .modal-dialog' ) ).transform )" );
    }

    /**
     * Wait for the dialog that asks a question, or shows a message, to open.
     */
    protected function waitForDialog( Browser $browser ): void
    {
        $this->waitForModal( $browser, self::DIALOG );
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

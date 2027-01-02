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

namespace Tests\Trait;

use Illuminate\Foundation\Console\ServeCommand;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Runs the application under test for the Dusk tests, with PHP's built-in web server.
 *
 * The application runs in the testing environment, so it reads .env.testing, never a developer's .env. It does
 * so on every request, so tests can change that file (see ModifiesEnv). The tests start the server themselves,
 * rather than use whatever is already listening, because they cannot tell which environment (and so which
 * database) another server is using. One server is shared by all Dusk tests in a PHPUnit run.
 */
trait ServesApplication
{
    private static ?Process $applicationServer = null;

    /**
     * Start the server, unless it is already running, and wait until it accepts connections.
     *
     * @param string $url where to serve the application; must match APP_URL in .env.ci
     */
    protected static function startApplicationServer( string $url ): void
    {
        if( self::$applicationServer?->isRunning() ) {
            return;
        }

        $host = (string) parse_url( $url, PHP_URL_HOST );
        $port = (int) parse_url( $url, PHP_URL_PORT );

        if( self::isListening( $host, $port ) ) {
            throw new RuntimeException(
                "Dusk tests start their own server on {$host}:{$port}, but something is already listening there. "
                . "Stop it first: it may be your own `php artisan serve`, or the server of a test run that was killed. "
                . "`lsof -i :{$port}` shows what it is."
            );
        }

        self::$applicationServer = new Process(
            [ PHP_BINARY, '-S', "{$host}:{$port}", dirname( __DIR__ ) . '/server.php' ],
            dirname( __DIR__, 2 ) . '/public',
            self::applicationServerEnvironment(),
            timeout: null,
        );
        self::$applicationServer->disableOutput();
        self::$applicationServer->start();

        register_shutdown_function( static function(): void {
            self::$applicationServer?->stop();
        } );

        for( $i = 0; $i < 100 && self::$applicationServer->isRunning(); $i++ ) {
            if( self::isListening( $host, $port ) ) {
                return;
            }
            usleep( 100_000 );
        }

        throw new RuntimeException( "Could not start the web server for the Dusk tests on {$host}:{$port}." );
    }

    /**
     * Remove everything but the basics from the server's environment (false unsets a variable).
     *
     * This process has already loaded .env.testing into its own environment. If the server inherited
     * those values they would take precedence over the file, and it would ignore changes tests make to it.
     *
     * @return array<string, string|false>
     */
    private static function applicationServerEnvironment(): array
    {
        $keep = [ ...ServeCommand::$passthroughVariables, 'HOME', 'USER', 'TMPDIR', 'LANG', 'LC_ALL' ];
        $all  = array_keys( getenv() + array_filter( $_ENV, is_scalar( ... ) ) );

        return [ ...array_fill_keys( array_diff( $all, $keep ), false ), 'APP_ENV' => 'testing' ];
    }

    private static function isListening( string $host, int $port ): bool
    {
        if( $socket = @fsockopen( $host, $port, $errno, $error, 1 ) ) {
            fclose( $socket );
            return true;
        }

        return false;
    }
}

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
 * Runs the application under test for the Dusk tests: `artisan serve` in the testing environment.
 *
 * The server reads .env.testing, never a developer's .env. The tests start it themselves, rather than
 * use whatever is already listening, because they cannot tell which environment (and so which database)
 * another server is using. One server is shared by all Dusk tests in a PHPUnit run.
 */
trait ServesApplication
{
    private static ?Process $applicationServer = null;

    /**
     * Start the server, unless it is already running, and wait until it accepts connections.
     *
     * @param string $url     where to serve the application; must match APP_URL in .env.ci
     * @param string $envFile the .env.testing file the server reads, and watches for changes
     */
    protected static function startApplicationServer( string $url, string $envFile ): void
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

        // artisan serve restarts itself when the file's modification time increases, with one second
        // resolution. Backdate it, so that a test which changes it straight away is always noticed.
        touch( $envFile, time() - 10 );

        // --tries=0: never fall back to another port, which the tests would not know about
        self::$applicationServer = new Process(
            [ PHP_BINARY, 'artisan', 'serve', '--env=testing', "--host={$host}", "--port={$port}", '--tries=0' ],
            dirname( $envFile ),
            self::applicationServerEnvironment(),
            timeout: null,
        );
        self::$applicationServer->start();

        register_shutdown_function( self::stopApplicationServer( ... ) );

        for( $i = 0; $i < 100; $i++ ) {
            if( self::isListening( $host, $port ) ) {
                return;
            }
            if( !self::$applicationServer->isRunning() ) {
                break;
            }
            usleep( 100_000 );
        }

        self::stopApplicationServer();
        throw new RuntimeException( "Could not start the application server for the Dusk tests:\n"
            . self::$applicationServer->getOutput() . self::$applicationServer->getErrorOutput() );
    }

    /**
     * Stop the server, including the PHP web server that artisan serve runs as a child process.
     *
     * artisan serve normally stops its child when it is told to stop itself, but Laravel does not register
     * signal handlers in the testing environment. The child would keep running, and keep the port in use.
     */
    private static function stopApplicationServer(): void
    {
        if( $pid = self::$applicationServer?->getPid() ) {
            $children = new Process( [ 'pgrep', '-P', (string) $pid ] );
            $children->run();

            foreach( array_filter( explode( "\n", $children->getOutput() ) ) as $child ) {
                posix_kill( (int) $child, SIGTERM );
            }
        }

        self::$applicationServer?->stop();
    }

    /**
     * Remove everything but the basics from the server's environment (false unsets a variable).
     *
     * This process has already loaded .env.testing into its own environment. If the server inherited
     * those values they would take precedence over the file, and it would ignore changes tests make to it.
     *
     * @return array<string, false>
     */
    private static function applicationServerEnvironment(): array
    {
        $keep = [ ...ServeCommand::$passthroughVariables, 'HOME', 'USER', 'TMPDIR', 'LANG', 'LC_ALL' ];
        $all  = array_keys( getenv() + array_filter( $_ENV, is_scalar( ... ) ) );

        return array_fill_keys( [ ...array_diff( $all, $keep ), 'APP_ENV' ], false );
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

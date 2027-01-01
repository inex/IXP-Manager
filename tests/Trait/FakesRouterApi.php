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

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Stands in for the API of routers (Bird's Eye), with prepared answers.
 */
trait FakesRouterApi
{
    private const string ROUTER_API_DIR = 'framework/testing/router-api';

    /**
     * Serve prepared answers as a router's API would, until the end of the test.
     *
     * @param array<string, array> $answers keyed by path, e.g. rs1/status
     *
     * @return string its URL
     */
    protected function startRouterApi( array $answers ): string
    {
        $dir = storage_path( self::ROUTER_API_DIR );
        foreach( $answers as $path => $answer ) {
            File::ensureDirectoryExists( dirname( "$dir/$path" ) );
            File::put( "$dir/$path", json_encode( $answer, JSON_THROW_ON_ERROR ) );
        }

        // let the system pick a free port
        $socket = stream_socket_server( 'tcp://127.0.0.1:0' );
        $host   = stream_socket_get_name( $socket, false );
        fclose( $socket );

        $api = new Process( [ PHP_BINARY, '-S', $host, '-t', $dir ], timeout: null );
        $api->disableOutput();
        $api->start();
        $this->beforeApplicationDestroyed( function() use ( $api, $dir ): void {
            $api->stop();
            File::deleteDirectory( $dir );
        } );

        for( $i = 0; $i < 50; $i++ ) {
            if( $connection = @fsockopen( "tcp://$host" ) ) {
                fclose( $connection );
                return "http://$host";
            }
            usleep( 100_000 );
        }

        throw new RuntimeException( "Could not start the router API for the tests on $host." );
    }
}

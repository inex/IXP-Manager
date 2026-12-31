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

namespace Tests\Api;

use Carbon\Carbon;
use Database\Seeders\Tests\PagesDataSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Configuration that the API generates for Nagios, DNS and sflow, compared with files in data/ci/known-good/api/.
 *
 * Router, MRTG and Smokeping configuration, and RIR objects, have tests of their own.
 *
 * To write the files again after an intended change, run with IXP_UPDATE_KNOWN_GOOD=1 and review the difference.
 */
class GeneratedConfigurationTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function urls(): array
    {
        $cases = [];

        foreach( [
            'nagios/customers/1/4', 'nagios/customers/2/6', 'nagios/switches/1', 'nagios/switches/2', 'nagios/birdseye-daemons',
            'nagios/birdseye-daemons/default/1', 'nagios/birdseye-bgp-sessions/1/4/2', 'nagios/birdseye-bgp-sessions/1/6/1',
            'dns/arpa/1/4/bind', 'dns/arpa/1/6/bind-full', 'sflow-receivers/pretag.map', 'sflow-receivers/receivers.lst',
        ] as $url ) {
            $cases[ $url ] = [ $url ];
        }

        return $cases;
    }

    #[DataProvider( 'urls' )]
    public function testConfigurationMatchesKnownGoodFile( string $url ): void
    {
        $this->travelTo( Carbon::parse( '2026-01-15 12:00:00' ) );
        $this->seed( PagesDataSeeder::class );

        $content = (string)$this->actingAs( $this->getSuperUser() )->get( "/admin/api/v4/{$url}" )->assertOk()->getContent();
        $content = preg_replace( '/^( +)\d{10}( +; Serial)$/m', '$1{time}$2', $content );

        $path = base_path( 'data/ci/known-good/api/' . str_replace( '/', '_', $url ) . '.txt' );

        if( getenv( 'IXP_UPDATE_KNOWN_GOOD' ) ) {
            file_put_contents( $path, $content );
        }

        $this->assertStringEqualsFile( $path, $content );
    }
}

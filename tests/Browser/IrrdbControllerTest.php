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

namespace Tests\Browser;

use Illuminate\Support\Facades\File;
use IXP\Models\IrrdbAsn;
use IXP\Models\IrrdbPrefix;
use IXP\Models\IrrdbUpdateLog;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

class IrrdbControllerTest extends DuskTestCase
{
    use FillsForms;

    private const string DIR = 'framework/testing/irrdb';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // a stand-in for bgpq3, and a cache that lasts longer than one request
        $dir = storage_path( self::DIR );
        File::ensureDirectoryExists( $dir );
        File::put( "$dir/bgpq3", "#!/bin/sh\ncase \"$*\" in *-6*) cat $dir/prefix-6 ;; *-3j*) cat $dir/asn ;; *) cat $dir/prefix-4 ;; esac\n" );
        chmod( "$dir/bgpq3", 0755 );
        $this->overrideServerConfig( [
            'ixp.irrdb.utility' => 'bgpq3', 'ixp.irrdb.bgpq3.path' => "$dir/bgpq3",
            'cache.default' => 'file', 'cache.stores.file.path' => "$dir/cache",
        ] );
    }

    #[\Override]
    protected function tearDown(): void
    {
        File::deleteDirectory( storage_path( self::DIR ) );
        parent::tearDown();
    }

    public function testListAndUpdate(): void
    {
        IrrdbPrefix::where( 'customer_id', 2 )->delete();
        IrrdbAsn::where( 'customer_id', 2 )->delete();
        foreach( [ '192.0.2.0/24', '198.51.100.0/24' ] as $prefix ) {
            IrrdbPrefix::create( [ 'customer_id' => 2, 'protocol' => 4, 'prefix' => $prefix, 'first_seen' => now()->subYear(), 'last_seen' => now()->subYear() ] );
        }
        $this->answer( [ '198.51.100.0/24', '203.0.113.0/24' ], [ '2001:db8:1::/48' ], [ 64496, 64511 ] );

        $this->browseAs( 'hecustuser', function( Browser $browser ): void {
            $others = IrrdbPrefix::where( 'customer_id', '!=', 2 )->count();
            $kept   = IrrdbPrefix::where( [ 'customer_id' => 2, 'prefix' => '198.51.100.0/24' ] )->firstOrFail();

            $browser->visit( '/irrdb/customer/2/prefix/4' )
                ->waitFor( '#irrdb-list_wrapper' )
                ->assertSee( 'IRRDB Prefixes IPv4 Entries (2)' )
                ->assertSeeIn( '#irrdb-list', '192.0.2.0/24' )
                ->assertDontSee( 'The IRRDB update process has completed.' );

            $browser->press( 'Update Prefixes' )
                ->waitForText( 'The IRRDB update process has completed.' )
                ->assertPathIs( '/irrdb/customer/2/prefix/4' )
                ->assertSee( '1 are new and have been added; and 1 are stale and have been removed' )
                ->assertSee( 'IRRDB Prefixes IPv4 Entries (2)' )
                ->assertSeeIn( '#irrdb-list', '203.0.113.0/24' )
                ->assertDontSeeIn( '#irrdb-list', '192.0.2.0/24' )
                ->assertDontSee( "It looks like you're a super admin!" );
            $this->assertPrefixes( [ '198.51.100.0/24', '203.0.113.0/24' ] );
            $this->assertEquals( $kept->first_seen, $kept->refresh()->first_seen );
            $this->assertTrue( $kept->last_seen > now()->subMinute()->toDateTimeString() );
            $this->assertSame( $others, IrrdbPrefix::where( 'customer_id', '!=', 2 )->count() );
            $this->assertNotNull( IrrdbUpdateLog::where( 'cust_id', 2 )->firstOrFail()->prefix_v4 );

            // the result is cached, so it is not looked up again
            $this->answer( [ '203.0.113.0/24' ], [ '2001:db8:1::/48' ], [ 64496 ] );
            $browser->waitForReload( fn( Browser $browser ) => $browser->press( 'Update Prefixes' ) );
            $this->assertPrefixes( [ '198.51.100.0/24', '203.0.113.0/24' ] );

            // the other list has its own
            $browser->visit( '/irrdb/customer/2/asn/4' )
                ->waitFor( '#irrdb-list_wrapper' )
                ->press( 'Update ASNs' )
                ->waitForText( 'The IRRDB update process has completed.' )
                ->assertSeeIn( '#irrdb-list', '64496' );
            $this->assertSame( [ 64496 ], IrrdbAsn::where( [ 'customer_id' => 2, 'protocol' => 4 ] )->pluck( 'asn' )->all() );
        } );

        // only a superuser can update it sooner
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $browser->visit( '/irrdb/customer/2/prefix/4' )
                ->press( 'force a cache refresh by clicking here' )
                ->waitForText( '0 are new and have been added; and 1 are stale and have been removed' );
            $this->assertPrefixes( [ '203.0.113.0/24' ] );
        } );
    }

    private function answer( array $v4, array $v6, array $asns ): void
    {
        $prefixes = fn( array $prefixes ): array => array_map( fn( string $prefix ): array => [ 'prefix' => $prefix, 'exact' => true ], $prefixes );
        foreach( [ 'prefix-4' => $prefixes( $v4 ), 'prefix-6' => $prefixes( $v6 ), 'asn' => $asns ] as $file => $list ) {
            File::put( storage_path( self::DIR . "/{$file}" ), json_encode( [ 'pl' => $list ] ) );
        }
    }

    private function assertPrefixes( array $prefixes ): void
    {
        $this->assertSame( $prefixes, IrrdbPrefix::where( [ 'customer_id' => 2, 'protocol' => 4 ] )->orderBy( 'prefix' )->pluck( 'prefix' )->all() );
    }
}

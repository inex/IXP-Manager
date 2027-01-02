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

namespace Tests\Utils;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use IXP\Exceptions\ConfigurationException;
use IXP\Exceptions\GeneralException;
use IXP\Exceptions\ProcessException;
use IXP\Utils\Bgpq3;

class Bgpq3Test extends TestCase
{
    public function testBgpPathRequired()
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage("The IXP_IRRDB_BGPQ3_PATH does not exist - provide an absolute path, or name of an executable in \$PATH");
        new Bgpq3( "/some/file" );
    }

    public function testExecutablesInPathAllowed()
    {
        Process::fake( [
            "'bgpq3' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'" => Process::result( $this->getAsnSampleData() ),
        ] );
        $bgpq3 = new Bgpq3( "bgpq3" );
        $bgpq3->getAsnList("AS-HEANET");
        $this->assertRan("'bgpq3' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");
    }

    public function testUnknownExecutableFromPATH()
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage("The IXP_IRRDB_BGPQ3_PATH provided was not found in the system \$PATH.");

        new Bgpq3( "unknowncommand" );
    }

    /**
     * PHP-FPM usually has no $PATH: look in the usual directories, and use the full path
     */
    public function testWithoutPATH(): void
    {
        $path = getenv( 'PATH' );
        putenv( 'PATH' );

        try {
            Process::fake( [ '*' => Process::result( $this->getAsnSampleData() ) ] );

            // (something that is always there)
            new Bgpq3( 'ls' )->getAsnList( 'AS-HEANET' );
            Process::assertRan( fn( PendingProcess $process, ProcessResult $result ) => str_starts_with( $result->command(), "'/bin/ls'" ) || str_starts_with( $result->command(), "'/usr/bin/ls'" ) );

            $this->expectException( ConfigurationException::class );
            $this->expectExceptionMessage( "'unknowncommand' was looked for in: /usr/local/bin, /usr/bin, /bin. If it is installed, set IXP_IRRDB_BGPQ3_PATH to its full path." );
            new Bgpq3( 'unknowncommand' );
        } finally {
            putenv( "PATH={$path}" );
        }
    }

    public function testNonFileExecutable()
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage("The configured IXP_IRRDB_BGPQ3_PATH provided was not a valid executable file.");

        new Bgpq3( "/" );
    }

    public function testFileNotExecutable()
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage("The configured IXP_IRRDB_BGPQ3_PATH provided was not a valid executable file.");

        new Bgpq3( "/etc/group" );
    }

    /**
     * This test ensures we load the right bgpq3 executable from the configuration when the container creates a Bgpq3
     */
    public function testAppResolvesBgpPathFromConfig()
    {
        Process::fake( [
            '*' => Process::result( $this->getAsnSampleData() )
        ] );

        app(Bgpq3::class)->getAsnList("AS-HEANET");

        $configProgram = config( 'ixp.irrdb.bgpq3.path' ) ;
        $this->assertRan("'$configProgram' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");
    }

    public function testSetPath()
    {
        Process::fake( [
            '*' => Process::result( $this->getAsnSampleData() )
        ] );

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $bgp->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // path can be modified
        $bgp->setPath("/bin/bgpq3")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'/bin/bgpq3' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");
    }

    public function testSetSources()
    {
        // no flags provided
        Process::fake( [
            '*' => Process::result( $this->getAsnSampleData() )
        ] );

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $bgp->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // Now the -S flag is set
        $bgp->setSources("RADB")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-S' 'RADB' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // can modify sources
        $bgp->setSources("RIPE")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-S' 'RIPE' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // can be unset
        $bgp->setSources("")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'", 2);
    }

    public function testSetWhois()
    {
        // no -h flag
        Process::fake( [
            '*' => Process::result( $this->getAsnSampleData() )
        ] );

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $bgp->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // now the -h flag is set
        $bgp->setWhois("whois.peeringdb.com")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-h' 'whois.peeringdb.com' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // can be unset
        $bgp->setWhois("")
            ->getAsnList("AS-HEANET");
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'", 2);
    }

    public function testGetAsnList()
    {
        // test command without specific flags..
        Process::fake( [
            '*' => Process::result( $this->getAsnSampleData() )
        ] );

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $this->assertEquals([112, 1213, 1921, 2128, 2850, 42310], $bgp->getAsnList("AS-HEANET"));
        $this->assertRan("'$program' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");

        // test command when invoked with whois + sources
        $bgp->setWhois("whois.radb.net")
            ->setSources("RIPE");
        $this->assertEquals([112, 1213, 1921, 2128, 2850, 42310], $bgp->getAsnList("AS-HEANET"));
        $this->assertRan("'$program' '-S' 'RIPE' '-h' 'whois.radb.net' '-3j' '-l' 'pl' '-f' '999' 'AS-HEANET'");
    }

    public function testGetAsnListJsonError()
    {
        Process::fake([
            "*" => Process::result( '{' ),
        ]);

        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $this->expectException(GeneralException::class);
        $this->expectExceptionMessage("Could not decode JSON response from BGPQ when fetching ASN list");
        $bgp->getAsnList("AS-HEANET");
    }

    public function testGetAsnListMissingPl()
    {
        Process::fake([
            "*" => Process::result( '{}' ),
        ]);

        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $this->expectException(GeneralException::class);
        $this->expectExceptionMessage("Named prefix list [pl] expected in decoded JSON but not found when fetching ASN list!");
        $bgp->getAsnList("AS-HEANET");
    }

    public function testGetPrefixListDefaultProto()
    {
        // test command without specific flags..
        Process::fake([
            "*" => Process::result( $this->getV4PrefixSampleData() ),
        ]);

        $expectingPrefixes = $this->getExpectedPrefixes( 4 );

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $this->assertEquals( $expectingPrefixes, $bgp->getPrefixList( "AS-HEANET" ) );
        $this->assertRan("'$program' '-l' 'pl' '-j' '-m' '24' 'AS-HEANET'");

        // test command when invoked with whois + sources
        $bgp->setWhois( "whois.radb.net" );
        $bgp->setSources( "RIPE" );
        $this->assertEquals( $expectingPrefixes, $bgp->getPrefixList( "AS-HEANET" ) );
        $this->assertRan("'$program' '-S' 'RIPE' '-h' 'whois.radb.net' '-l' 'pl' '-j' '-m' '24' 'AS-HEANET'");
    }

    public function testGetPrefixListV4()
    {
        Process::fake([
            "*" => Process::result( $this->getV4PrefixSampleData() ),
        ]);

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $this->assertEquals($this->getExpectedPrefixes( 4 ), $bgp->getPrefixList("AS-HEANET", 4));
        $this->assertRan("'$program' '-l' 'pl' '-j' '-m' '24' 'AS-HEANET'");
    }

    public function testGetPrefixListV6()
    {
        Process::fake([
            "*" => Process::result( $this->getV6PrefixSampleData() ),
        ]);

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $this->assertEquals($this->getExpectedPrefixes( 6 ), $bgp->getPrefixList("AS-HEANET", 6));
        $this->assertRan("'$program' '-6' '-l' 'pl' '-j' '-m' '48' 'AS-HEANET'");
    }

    public function testGetPrefixListInvalidJson()
    {
        Process::fake([
            "*" => Process::result('{'),
        ]);

        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $this->expectException(GeneralException::class);
        $this->expectExceptionMessage("Could not decode JSON response from BGPQ");
        $bgp->getPrefixList("AS-HEANET");
    }

    public function testGetPrefixListMissingPl()
    {
        Process::fake([
            "*" => Process::result('{}'),
        ]);

        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $this->expectException(GeneralException::class);
        $this->expectExceptionMessage("Named prefix list [pl] expected in decoded JSON but not found!");
        $bgp->getPrefixList("AS-HEANET");
    }

    public function testProcessFailure()
    {
        Process::fake([
            "*" => Process::result('', '', 1),
        ]);

        $program = config('ixp.irrdb.bgpq3.path');
        $bgp = new Bgpq3( $program );
        $this->expectException(ProcessException::class);
        $this->expectExceptionMessage("Error executing command with: '$program' '-l' 'pl' '-j' '-m' '24' 'AS-HEANET'" );
        $bgp->getPrefixList("AS-HEANET");
    }

    public function testLiveUsingPATH()
    {
        $bgpq3 = new Bgpq3( "bgpq3" );
        $this->assertEquals( [ 112, 1213, 1921, 2128, 2850, 42310 ], $bgpq3->getAsnList("AS-HEANET") );
    }

    public function testLiveGetAsns()
    {
        $bgp = new Bgpq3( config( 'ixp.irrdb.bgpq3.path' ) );
        $this->assertEquals( [ 112, 1213, 1921, 2128, 2850, 42310 ], $bgp->getAsnList( "AS-HEANET" ) );
    }

    public function testLiveGetPrefixesV4()
    {
        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $prefixes = $bgp->getPrefixList("AS-HEANET");
        $this->assertTrue(in_array("134.226.0.0/16", $prefixes));
        $this->assertTrue(in_array("140.203.0.0/16", $prefixes));
    }

    public function testLiveGetPrefixesV6()
    {
        $bgp = new Bgpq3( config('ixp.irrdb.bgpq3.path') );
        $prefixes = $bgp->getPrefixList("AS-HEANET", 6);
        $this->assertTrue(in_array("2001:770::/32", $prefixes));
        $this->assertTrue(in_array("2a01:4b0::/32", $prefixes));
    }

    /**
     * PendingProcess has the arguments provided to Process::start/Process::run
     * whereas ProcessResult has the assembled command - use that
     */
    private function assertRan(string $expectedCommand, int $times = 1): void
    {
        Process::assertRanTimes(fn (PendingProcess $proc, ProcessResult $result) => $result->command() === $expectedCommand, $times);
    }

    /**
     * Extract a list of prefixes from the test data source, for a given protocol
     * @param int $proto
     * @return array
     */
    private function getExpectedPrefixes(int $proto): array
    {
        return array_column( json_decode( file_get_contents( "data/ci/known-good/bgpq3/heanet-prefixes-v" . $proto . ".json" ), true )[ 'pl' ], 'prefix' );
    }

    private function getAsnSampleData(): string
    {
        return \file_get_contents("data/ci/known-good/bgpq3/heanet-asns.json");
    }

    private function getV4PrefixSampleData(): string
    {
        return \file_get_contents( "data/ci/known-good/bgpq3/heanet-prefixes-v4.json" );
    }

    private function getV6PrefixSampleData(): string
    {
        return \file_get_contents( "data/ci/known-good/bgpq3/heanet-prefixes-v6.json" );
    }
}
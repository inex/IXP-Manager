<?php
declare(strict_types=1);

namespace Tests\Tasks\Router;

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
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use IXP\Models\Router;
use IXP\Tasks\Router\ConfigurationGenerator as RouterConfigurationGenerator;

use Tests\TestCase;

/**
 * PHPUnit test class to test the configuration generation of router configurations
 * against known good configurations for IXP\Tasks\Router\ConfigurationGenerator
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Tasks\Router
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class GenerateConfigurationBird2ServerTest extends TestCase
{
    public $rshandles    = [
        'b2-rs1-lan1-ipv4',
        'b2-rs1-lan1-ipv6',
    ];

    public function testRouteServerBirdConfigurationGeneration(): void
    {
        foreach( $this->rshandles as $handle )
        {
            $router = Router::whereHandle( $handle )->get()->first();
            $conf = new RouterConfigurationGenerator( $router )->render()->render();

            $knownGoodConf = file_get_contents( base_path() . "/data/ci/known-good/ci-apiv4-{$handle}.conf" );
            $this->assertFalse( $knownGoodConf === false, "RS Conf generation - could not load known good file ci-apiv4-{$handle}.conf" );

            // clean the configs to remove the comment lines and white space which are irrelevant
            $conf          = preg_replace( "/^#.*$/m", "", $conf          );
            $knownGoodConf = preg_replace( "/^#.*$/m", "", $knownGoodConf );
            $conf          = preg_replace( "/^\s+$/m", "", $conf          );
            $knownGoodConf = preg_replace( "/^\s+$/m", "", $knownGoodConf );

            $this->assertEquals( $knownGoodConf, $conf, "Known good and generated RS configuration for {$handle} do not match" );
        }
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function skins(): array
    {
        $cases = [];

        foreach( [ 'foil', 'blade' ] as $skin ) {
            foreach( [ 'bird2', 'bird2-2025' ] as $template ) {
                foreach( [ 'b2-rs1-lan1-ipv4', 'b2-rs1-lan1-ipv6' ] as $handle ) {
                    $cases[ "{$skin} skin, {$template}, {$handle}" ] = [ $skin, $template, $handle ];
                }
            }
        }

        return $cases;
    }

    /**
     * An IXP can have its own filters for a network in its skin, as Foil or Blade templates. They must be in the
     * import and export filters of that network, and nowhere else.
     */
    #[DataProvider( 'skins' )]
    public function testFiltersOfSkinForOneNetwork( string $skin, string $template, string $handle ): void
    {
        $router           = Router::whereHandle( $handle )->firstOrFail();
        $router->template = "api/v4/router/server/{$template}/standard";

        $default = new RouterConfigurationGenerator( $router )->render()->render();
        $this->assertStringNotContainsString( 'filter of a skin', $default );

        View::getFinder()->prependLocation( __DIR__ . "/skins/{$skin}" );
        View::getFinder()->flush();
        $skinned = new RouterConfigurationGenerator( $router )->render()->render();

        foreach( [ 'import', 'export' ] as $direction ) {
            $expected = "    # {$skin} {$direction} filter of a skin for AS1213, IPv{$router->protocol}\n"
                . "    if ( bgp_path.len > 1 && net.len < 24 ) then bgp_community.add( (0,1213) );\n";

            // from the start of the network's filter to the closing brace at the start of a line
            $this->assertSame( 1, preg_match( "/^filter f_{$direction}_as1213\b.*?^}/ms", $skinned, $filter ) );
            $this->assertStringContainsString( trim( $expected ), $filter[ 0 ] );
            $this->assertSame( 1, substr_count( $skinned, "{$direction} filter of a skin" ) );
            $this->assertGreaterThan( 1, preg_match_all( "/^filter f_{$direction}_as/m", $skinned ) );
        }

        // nothing else is different
        $lines = fn( string $config ): array => array_values( array_filter( explode( "\n", $config ),
            fn( string $line ): bool => trim( $line ) !== '' && !str_starts_with( $line, '# Generated:' ) ) );
        $this->assertCount( 4, $added = array_diff( $lines( $skinned ), $lines( $default ) ) ?: [] );
        $this->assertSame( $lines( $default ), array_values( array_diff_key( $lines( $skinned ), $added ) ) );
    }
}

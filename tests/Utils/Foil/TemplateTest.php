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

namespace Tests\Utils\Foil;

use Foil\Engine;
use Illuminate\Foundation\Application;
use Tests\TestCase;

/**
 * Foil and Blade templates that use each other, including those of an IXP's own skin.
 */
class TemplateTest extends TestCase
{
    /**
     * Use the templates in views/, with a skin that is searched before the defaults.
     */
    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        $app[ 'config' ]->set( 'view.paths', [ __DIR__ . '/views/skin', __DIR__ . '/views/default', resource_path( 'views' ) ] );
    }

    public function testFoilTemplateInsertsBladeTemplates(): void
    {
        $this->assertRenders( '<layout>[blade A&amp;B x foil A&amp;B] [foil A&amp;B] [blade A&amp;B - foil A&amp;B] [] </layout>', 'foil-page' );
    }

    public function testFoilTemplateInsertsBladeTemplateOfSkin(): void
    {
        $this->assertRenders( 'skin', 'foil-page-2' );
    }

    public function testBladePageWithFoilLayoutOfSkin(): void
    {
        $this->assertRenders( '<skin>A&amp;B|<b>A&amp;B</b> foil A&amp;B|default script page script |unused</skin>', 'blade-page' );
        // nothing is left over for the next page
        $this->assertRenders( '<layout>[blade A&amp;B x foil A&amp;B] [foil A&amp;B] [blade A&amp;B - foil A&amp;B] [] </layout>', 'foil-page' );
    }

    public function testEachFindsItsOwnWhenThereAreBoth(): void
    {
        $this->assertRenders( 'blade', 'both' );
        $this->assertSame( 'foil', resolve( Engine::class )->render( 'both' ) );
    }

    private function assertRenders( string $expected, string $view ): void
    {
        $this->assertSame( $expected, trim( preg_replace( '/\s+/', ' ', view( $view, [ 'name' => 'A&B' ] )->render() ) ) );
    }
}

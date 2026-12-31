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

namespace IXP\Utils\Foil;

use Foil\Engine;
use Foil\Template\Template as FoilTemplate;
use Illuminate\Contracts\View\Factory;
use InvalidArgumentException;
use Override;

/**
 * Foil's template class, which can also insert Blade templates.
 *
 * The default templates are being converted from Foil to Blade. A Foil template of an IXP's own skin can still insert
 * them, whichever of the two they are.
 */
class Template extends FoilTemplate
{
    /**
     * @param string|array $template
     */
    #[Override]
    public function insert( $template, array $data = [], ?array $only = null ): string
    {
        if( !is_string( $template ) || !( $path = $this->findView( $template ) ) ) {
            return parent::insert( $template, $data, $only );
        }

        if( str_ends_with( $path, '.foil.php' ) ) {
            return parent::insert( $path, $data, $only );
        }

        $engine = resolve( Engine::class );
        $engine->fire( 'f.template.prepartial', $template, $data, $this );
        $output = resolve( Factory::class )->file( $path, $this->buildContext( $data, $only ) )->render();
        $engine->fire( 'f.template.afterpartial', $this );

        return $output;
    }

    /**
     * @param string|array $template
     */
    #[Override]
    public function insertif( $template, array $data = [], ?array $only = null ): string
    {
        return is_string( $template ) && $this->findView( $template )
            ? $this->insert( $template, $data, $only )
            : parent::insertif( $template, $data, $only );
    }

    /**
     * Find a template as Laravel does: in the skin and then in the default templates, as either Blade or Foil.
     */
    private function findView( string $template ): ?string
    {
        try {
            // some templates are inserted with their extension
            return resolve( Factory::class )->getFinder()->find( preg_replace( '/\.(foil|blade)\.php$/', '', $template ) );
        } catch( InvalidArgumentException ) {
            return null;
        }
    }
}

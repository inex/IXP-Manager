<?php

namespace IXP\Services;

/*
 * Copyright (C) 2009 - 2020 Internet Neutral Exchange Association Company Limited By Guarantee.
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
use Illuminate\Contracts\View\Engine as EngineInterface;
use Illuminate\View\Factory as ViewFactory;

use Foil\Engine as EngineFoil;

final class FoilEngine implements EngineInterface
{
    private EngineFoil $engine;

    public function __construct( EngineFoil $engine )
    {
        $this->engine = $engine;
    }

    public function engine(): EngineFoil
    {
        return $this->engine;
    }

    /**
     * Get the evaluated contents of the view.
     *
     * @param  string  $path
     * @param  array   $data
     *
     * @return string
     */
    #[\Override]
    public function get( $path, array $data = array() ): string
    {
        if( $sections = $this->bladeSections( $path ) ) {
            return $this->engine->render( 'layouts/foil-from-blade', array_merge( $data, [ 'foilLayout' => $path, 'bladeSections' => $sections ] ) );
        }

        return $this->engine->render( $path, $data );
    }

    /**
     * The sections of a Blade page, if the template to render is the layout that it extends.
     *
     * The default layouts are Blade templates for Blade pages, but an IXP's own skin may still have a Foil layout.
     *
     * @return array<string, array{content: string, keepDefault: bool}>
     */
    private function bladeSections( string $path ): array
    {
        $sections = [];

        foreach( view()->getSections() as $name => $content ) {
            $parent            = ViewFactory::parentPlaceholder( $name );
            $sections[ $name ] = [
                'content'     => str_replace( $parent, '', (string)$content ),
                'keepDefault' => str_contains( (string)$content, $parent ),
            ];
        }

        // (a partial that a Blade page includes has no sections of its own)
        return $sections && str_contains( (string)file_get_contents( $path ), '->section(' ) ? $sections : [];
    }
}
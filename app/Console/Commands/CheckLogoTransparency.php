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

namespace IXP\Console\Commands;

use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Exceptions\ImageDecoderException;
use Intervention\Image\ImageManager;
use IXP\Utils\Image\BorderTransparencyChecker;

class CheckLogoTransparency extends \Illuminate\Console\Command
{
    public $signature = 'utils:check-logo-transparency
            {path : Search this root directory (recursively) for non-transparent logos}
            {--ratio=0.2 : The ratio of transparent pixels to consider a logo transparent}
    ';

    public $description = 'Performs a recursive search in the provided directory looking for logos which do not have enough transparency at the edges.';

    public function handle(): int
    {
        $rootDirectory = $this->argument( 'path' );
        $ratio = (float) ($this->option('ratio') ?? 0.2);

        if (!file_exists($rootDirectory) || !is_dir($rootDirectory)) {
            $this->error( 'The specified path does not exist or is not a directory' );
            return 1;
        }

        $checker = new BorderTransparencyChecker();

        foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $rootDirectory ) ) as $file) {
            /** @var \SplFileInfo $file */
            if( str_contains( $file->getFilename(), ".png" ) ) {
                try {
                    $img = ImageManager::usingDriver(GdDriver::class)
                        ->decodePath( $file );
                } catch (ImageDecoderException $e) {
                    $this->error( 'Could not decode image - skipping: ' . $file->getRealPath() );
                    continue;
                }

                if (!$checker->isBorderSufficientlyTransparent( $img, $ratio )) {
                    $this->warn($file->getRealPath());
                }
            }
        }

        return 0;
    }
}
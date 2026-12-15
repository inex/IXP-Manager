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

namespace IXP\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Exceptions\ImageDecoderException;
use Intervention\Image\ImageManager;
use IXP\Utils\Image\BorderTransparencyChecker;
use Override;

/**
 * This rule checks that an image has a transparent border (as proxy for 'transparent background')
 */
final readonly class TransparentBorder implements ValidationRule
{
    public function __construct( private float $threshold = 0.9 ) {}

    #[Override]
    public function validate( string $attribute, mixed $value, Closure $fail ): void
    {
        try {
            $img = ImageManager::usingDriver( GdDriver::class )->decodeSplFileInfo( $value );
        } catch( ImageDecoderException ) {
            $fail( 'The :attribute could not be read as an image.' );
            return;
        }

        $checker = new BorderTransparencyChecker();
        if( !$checker->isBorderSufficientlyTransparent( $img, $this->threshold ) ) {
            $fail( 'The :attribute must have a transparent background.' );
        }
    }
}

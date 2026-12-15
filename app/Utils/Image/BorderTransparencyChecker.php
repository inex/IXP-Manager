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

namespace IXP\Utils\Image;

use Intervention\Image\Interfaces\ImageInterface;

/**
 * This helper class takes an image and checks that the transparency at the border of the image is
 * meets the provided threshold.
 */
class BorderTransparencyChecker
{
    public function isBorderSufficientlyTransparent( ImageInterface $img, float $threshold ): bool
    {
        $w = $img->width();
        $h = $img->height();

        $total = 0;
        $transparent = 0;

        for( $x = 0; $x < $w; $x++ ) {
            $this->checkTransparencyAtCoordinates( $img, $x, 0, $total, $transparent );
            if( $h > 1 ) {
                $this->checkTransparencyAtCoordinates( $img, $x, $h - 1, $total, $transparent );
            }
        }

        for( $y = 1; $y < $h - 1; $y++ ) {
            $this->checkTransparencyAtCoordinates( $img, 0, $y, $total, $transparent );
            if( $w > 1 ) {
                $this->checkTransparencyAtCoordinates( $img, $w - 1, $y, $total, $transparent );
            }
        }

        return $transparent / $total >= $threshold;
    }

    private function checkTransparencyAtCoordinates( ImageInterface $img, int $x, int $y, &$total, &$transparent ): void
    {
        $total++;
        if( $img->colorAt( $x, $y )->isTransparent() ) {
            $transparent++;
        }
    }
}
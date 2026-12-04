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

namespace Tests\Services\Grapher\Graph;

use Illuminate\Foundation\Testing\TestCase;
use IXP\Services\Grapher\Graph\CoreBundle;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CoreBundleTest extends TestCase
{
    public function testProcessParameterSide(): void
    {
        // Known values are returned as is
        $this->assertEquals("a", CoreBundle::processParameterSide("a"));
        $this->assertEquals("b", CoreBundle::processParameterSide("b"));

        // Unknown value leads to abort(404)
        $this->expectException(NotFoundHttpException::class);
        CoreBundle::processParameterSide("");
    }
}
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
use IXP\Services\Grapher\Graph\Latency;

class LatencyTest extends TestCase
{
    public function testProcessParameterPeriod(): void
    {
        // null value or default leads to defaults
        $this->assertEquals(Latency::PERIOD_DEFAULT, Latency::processParameterPeriod(null, null));

        $this->assertEquals(Latency::PERIOD_DEFAULT, Latency::processParameterPeriod(""));

        // Unknown value leads to default
        $this->assertEquals(Latency::PERIOD_DEFAULT, Latency::processParameterPeriod("unknown"));

        // Default param is used (if value is unknown) if it's not null
        $this->assertEquals("", Latency::processParameterPeriod(null, ""));
        $this->assertEquals("some-default", Latency::processParameterPeriod("", "some-default"));
        $this->assertEquals("some-default", Latency::processParameterPeriod(null, "some-default"));

        // Known values are returned as is
        $this->assertEquals(Latency::PERIOD_3HOURS, Latency::processParameterPeriod(Latency::PERIOD_3HOURS));
        $this->assertEquals(Latency::PERIOD_30HOURS, Latency::processParameterPeriod(Latency::PERIOD_30HOURS));
        $this->assertEquals(Latency::PERIOD_10DAYS, Latency::processParameterPeriod(Latency::PERIOD_10DAYS));
        $this->assertEquals(Latency::PERIOD_1YEAR, Latency::processParameterPeriod(Latency::PERIOD_1YEAR));
    }

    public function testResolvePeriod(): void
    {
        $this->assertEquals(Latency::PERIOD_3HOURS, Latency::resolvePeriod(Latency::PERIOD_3HOURS));
        $this->assertEquals(Latency::PERIOD_30HOURS, Latency::resolvePeriod(Latency::PERIOD_30HOURS));
        $this->assertEquals(Latency::PERIOD_10DAYS, Latency::resolvePeriod(Latency::PERIOD_10DAYS));
        $this->assertEquals(Latency::PERIOD_1YEAR, Latency::resolvePeriod(Latency::PERIOD_1YEAR));

        // period needs to match exactly or Unknown is returned
        $this->assertEquals("Unknown", Latency::resolvePeriod(Latency::PERIOD_1YEAR . "x"));
        $this->assertEquals("Unknown", Latency::resolvePeriod(""));
        $this->assertEquals("Unknown", Latency::resolvePeriod("3h"));
    }
}
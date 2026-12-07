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
use IXP\Services\Grapher\Graph;

class GraphTest extends TestCase
{
    public function testProcessParameterPeriod(): void
    {
        // null value or default leads to defaults
        $this->assertEquals(Graph::PERIOD_DEFAULT, Graph::processParameterPeriod());

        // Unknown value leads to default
        $this->assertEquals(Graph::PERIOD_DEFAULT, Graph::processParameterPeriod(""));
        $this->assertEquals(Graph::PERIOD_DEFAULT, Graph::processParameterPeriod("unknown"));

        // Default param is used (if value is unknown) if it's not null
        $this->assertEquals("", Graph::processParameterPeriod(null, ""));
        $this->assertEquals("some-default", Graph::processParameterPeriod("", "some-default"));
        $this->assertEquals("some-default", Graph::processParameterPeriod(null, "some-default"));

        // Known values are returned as is
        $this->assertEquals(Graph::PERIOD_DAY, Graph::processParameterPeriod(Graph::PERIOD_DAY));
        $this->assertEquals(Graph::PERIOD_WEEK, Graph::processParameterPeriod(Graph::PERIOD_WEEK));
        $this->assertEquals(Graph::PERIOD_MONTH, Graph::processParameterPeriod(Graph::PERIOD_MONTH));
        $this->assertEquals(Graph::PERIOD_YEAR, Graph::processParameterPeriod(Graph::PERIOD_YEAR));
        $this->assertEquals(Graph::PERIOD_DEFAULT, Graph::processParameterPeriod(Graph::PERIOD_CUSTOM)); # custom is only in extended

        // Extended field test
        $this->assertEquals(Graph::PERIOD_DAY, Graph::processParameterPeriod(Graph::PERIOD_DAY, null, true));
        $this->assertEquals(Graph::PERIOD_WEEK, Graph::processParameterPeriod(Graph::PERIOD_WEEK, null, true));
        $this->assertEquals(Graph::PERIOD_MONTH, Graph::processParameterPeriod(Graph::PERIOD_MONTH, null, true));
        $this->assertEquals(Graph::PERIOD_YEAR, Graph::processParameterPeriod(Graph::PERIOD_YEAR, null, true));
        $this->assertEquals(Graph::PERIOD_CUSTOM, Graph::processParameterPeriod(Graph::PERIOD_CUSTOM, null, true));
    }

    public function testResolvePeriod(): void
    {
        $this->assertEquals("Day", Graph::resolvePeriod(Graph::PERIOD_DAY));
        $this->assertEquals("Week", Graph::resolvePeriod(Graph::PERIOD_WEEK));
        $this->assertEquals("Month", Graph::resolvePeriod(Graph::PERIOD_MONTH));
        $this->assertEquals("Year", Graph::resolvePeriod(Graph::PERIOD_YEAR));

        // period needs to match exactly or Unknown is returned
        $this->assertEquals("Unknown", Graph::resolvePeriod(Graph::PERIOD_YEAR . "x"));
        $this->assertEquals("Unknown", Graph::resolvePeriod(""));
        $this->assertEquals("Unknown", Graph::resolvePeriod("3h"));
    }

    public function testProcessParameterProtocol(): void
    {
        // null value leads to defaults
        $this->assertEquals(Graph::PROTOCOL_DEFAULT, Graph::processParameterProtocol());

        // Unknown value leads to default
        $this->assertEquals(Graph::PROTOCOL_DEFAULT, Graph::processParameterProtocol(""));
        $this->assertEquals(Graph::PROTOCOL_DEFAULT, Graph::processParameterProtocol("unknown"));

        // Known values are returned as is
        $this->assertEquals(Graph::PROTOCOL_ALL, Graph::processParameterProtocol(Graph::PROTOCOL_ALL));
        $this->assertEquals(Graph::PROTOCOL_IPV4, Graph::processParameterProtocol(Graph::PROTOCOL_IPV4));
        $this->assertEquals(Graph::PROTOCOL_IPV6, Graph::processParameterProtocol(Graph::PROTOCOL_IPV6));
    }

    public function testResolveProtocol(): void
    {
        $this->assertEquals("All", Graph::resolveProtocol(Graph::PROTOCOL_ALL));
        $this->assertEquals("IPv4", Graph::resolveProtocol(Graph::PROTOCOL_IPV4));
        $this->assertEquals("IPv6", Graph::resolveProtocol(Graph::PROTOCOL_IPV6));

        // protocol needs to match exactly or Unknown is returned
        $this->assertEquals("Unknown", Graph::resolveProtocol(Graph::PROTOCOL_ALL . "x"));
        $this->assertEquals("Unknown", Graph::resolveProtocol(""));
        $this->assertEquals("Unknown", Graph::resolveProtocol("IP"));
        $this->assertEquals("Unknown", Graph::resolveProtocol("4"));
    }

    public function testProcessParameterRealProtocol(): void
    {
        // null value leads to defaults
        $this->assertEquals(Graph::PROTOCOL_IPV4, Graph::processParameterRealProtocol());

        // Unknown value leads to default
        $this->assertEquals(Graph::PROTOCOL_IPV4, Graph::processParameterRealProtocol(""));
        $this->assertEquals(Graph::PROTOCOL_IPV4, Graph::processParameterRealProtocol("unknown"));

        // Known values are returned as is
        $this->assertEquals(Graph::PROTOCOL_IPV4, Graph::processParameterRealProtocol(Graph::PROTOCOL_IPV4));
        $this->assertEquals(Graph::PROTOCOL_IPV6, Graph::processParameterRealProtocol(Graph::PROTOCOL_IPV6));
    }

    public function testProcessParameterCategory(): void
    {
        // null value or default leads to defaults
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory());
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(null, false));
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(null, true));

        // Unknown value leads to default
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(""));
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory("unknown"));

        // Known values are returned as is
        $this->assertEquals(Graph::CATEGORY_BITS, Graph::processParameterCategory(Graph::CATEGORY_BITS));
        $this->assertEquals(Graph::CATEGORY_PACKETS, Graph::processParameterCategory(Graph::CATEGORY_PACKETS));
        $this->assertEquals(Graph::CATEGORY_ERRORS, Graph::processParameterCategory(Graph::CATEGORY_ERRORS));
        $this->assertEquals(Graph::CATEGORY_DISCARDS, Graph::processParameterCategory(Graph::CATEGORY_DISCARDS));
        $this->assertEquals(Graph::CATEGORY_BROADCASTS, Graph::processParameterCategory(Graph::CATEGORY_BROADCASTS));

        // Bits/packets only
        $this->assertEquals(Graph::CATEGORY_BITS, Graph::processParameterCategory(Graph::CATEGORY_BITS, true));
        $this->assertEquals(Graph::CATEGORY_PACKETS, Graph::processParameterCategory(Graph::CATEGORY_PACKETS, true));
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(Graph::CATEGORY_ERRORS, true));
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(Graph::CATEGORY_DISCARDS, true));
        $this->assertEquals(Graph::CATEGORY_DEFAULT, Graph::processParameterCategory(Graph::CATEGORY_BROADCASTS, true));
    }

    public function testResolveCategory(): void
    {
        $this->assertEquals("Bits", Graph::resolveCategory(Graph::CATEGORY_BITS));
        $this->assertEquals("Packets", Graph::resolveCategory(Graph::CATEGORY_PACKETS));
        $this->assertEquals("Errors", Graph::resolveCategory(Graph::CATEGORY_ERRORS));
        $this->assertEquals("Discards", Graph::resolveCategory(Graph::CATEGORY_DISCARDS));
        $this->assertEquals("Broadcasts", Graph::resolveCategory(Graph::CATEGORY_BROADCASTS));

        // period needs to match exactly or Unknown is returned
        $this->assertEquals("Unknown", Graph::resolveCategory(Graph::CATEGORY_BITS . "x"));
        $this->assertEquals("Unknown", Graph::resolveCategory(""));
        $this->assertEquals("Unknown", Graph::resolveCategory("b"));
    }

    public function testProcessParameterType(): void
    {
        // null value or default leads to defaults
        $this->assertEquals(Graph::TYPE_DEFAULT, Graph::processParameterType());

        // Unknown value leads to default
        $this->assertEquals(Graph::TYPE_DEFAULT, Graph::processParameterType(""));
        $this->assertEquals(Graph::TYPE_DEFAULT, Graph::processParameterType("unknown"));

        // Known values are returned as is
        $this->assertEquals(Graph::TYPE_PNG, Graph::processParameterType(Graph::TYPE_PNG));
        $this->assertEquals(Graph::TYPE_LOG, Graph::processParameterType(Graph::TYPE_LOG));
        $this->assertEquals(Graph::TYPE_RRD, Graph::processParameterType(Graph::TYPE_RRD));
        $this->assertEquals(Graph::TYPE_JSON, Graph::processParameterType(Graph::TYPE_JSON));
    }
}
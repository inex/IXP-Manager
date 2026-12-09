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

namespace IXP\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use IXP\Exceptions\Utils\TrustProxiesConfigurationException;
use IXP\Utils\TrustProxiesConfig;
use Override;

/**
 * TrustProxies extends Laravel's own middleware, but provides it's trusted proxies and headers from configuration.
 * This allows your application to trust RFC7239 Forward headers, or X-Forwarded-* headers from known trusted proxies,
 * so the received data can be used to rebuild the application URL, or obtain the client's IP faithfully.
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 */
final class TrustProxies extends Middleware
{
    public function __construct(
        private readonly TrustProxiesConfig $config
    ) {}

    /**
     * @throws TrustProxiesConfigurationException
     */
    #[Override]
    public function headers(): int
    {
        return $this->config->headers();
    }

    /**
     * @throws TrustProxiesConfigurationException
     */
    #[Override]
    public function proxies(): array|string|null
    {
        return $this->config->proxies();
    }
}
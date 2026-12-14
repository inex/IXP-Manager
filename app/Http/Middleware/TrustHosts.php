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

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Middleware\TrustHosts as Middleware;
use IXP\Exceptions\Utils\TrustHostsConfigurationException;
use IXP\Utils\TrustHostsConfig;
use Override;

/**
 * TrustHosts extends Laravel's own middleware, but provides it's trusted hosts from configuration.
 *
 * TrustHosts checks incoming requests Host (or forwarded Host) headers against a list of accepted hosts.
 * This protects your application from HTTP Host header spoofing.
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 */
final class TrustHosts extends Middleware
{
    public function __construct(Application $app, private readonly TrustHostsConfig $config)
    {
        parent::__construct( $app );
    }

    /**
     * Get the host patterns that should be trusted.
     *
     * @return string[]
     * @throws \IXP\Exceptions\Utils\TrustHostsConfigurationException
     */
    #[Override]
    public function hosts(): array
    {
        $hosts = $this->config->hosts();

        if ($hosts === [] && $this->shouldSpecifyTrustedHosts()) {
            throw new TrustHostsConfigurationException( "No trusted hosts configured - set a valid APP_URL or TRUSTED_HOSTS" );
        }

        return $hosts;
    }
}
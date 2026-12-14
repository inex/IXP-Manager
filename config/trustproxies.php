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

return [
    /**
     * Headers to trust when determining the origin of the request - that is, the original
     * client ip, and request host, port, protocol, and route prefix.
     * If TRUSTED_PROXIES is set, we trust 'for' by default.
     */
    'headers' => env( 'TRUSTED_HEADERS', env( 'TRUSTED_PROXIES' ) != null ? 'for' : null ),

    /**
     * List of proxies (IPs or CIDR ranges) whose headers we trust when determining the origin of the request.
     */
    'proxies' => env( 'TRUSTED_PROXIES', null ),
];
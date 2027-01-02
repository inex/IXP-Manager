<?php

namespace IXP\Services\Diagnostics;

/*
 * Copyright (C) 2009 - 2024 Internet Neutral Exchange Association Company Limited By Guarantee.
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

use IXP\Models\User;

/**
 * Diagnostics Service - Result Container
 *
 * @author     Barry O'Donovan  <barry@opensolutions.ie>
 * @author     Laszlo Kiss      <laszlo@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Services\Grapher
 * @copyright  Copyright (C) 2009 - 2024 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */

class DiagnosticResult
{
    public const int TYPE_FATAL    = 1000;
    public const int TYPE_ERROR    = 900;
    public const int TYPE_WARN     = 800;
    public const int TYPE_GOOD     = 600;
    public const int TYPE_INFO     = 500;
    public const int TYPE_UNKNOWN  = 400;
    public const int TYPE_DEBUG    = 200;
    public const int TYPE_TRACE    = 100;

    public static array $RESULT_TYPES_TEXT = [
        self::TYPE_FATAL   => 'Fatal',
        self::TYPE_ERROR   => 'Error',
        self::TYPE_WARN    => 'Warning',
        self::TYPE_INFO    => 'Info',
        self::TYPE_UNKNOWN => 'Unknown',
        self::TYPE_GOOD    => 'Good',
        self::TYPE_DEBUG   => 'Debug',
        self::TYPE_TRACE   => 'Trace',
    ];

    public static array $RESULT_TYPES_ICON_STYLE = [
        self::TYPE_FATAL   => 'badge text-bg-danger',
        self::TYPE_ERROR   => 'badge bg-danger-subtle text-danger-emphasis',
        self::TYPE_WARN    => 'badge text-bg-warning',
        self::TYPE_INFO    => 'badge text-bg-info',
        self::TYPE_UNKNOWN => 'badge text-bg-dark',
        self::TYPE_GOOD    => 'badge text-bg-success',
        self::TYPE_DEBUG   => 'badge bg-secondary-subtle text-secondary-emphasis',
        self::TYPE_TRACE   => 'badge text-bg-secondary',
    ];


    public function __construct(
        public string $name,
        public int $result,
        public ?string $narrative = null,
        public int $auth = User::AUTH_SUPERUSER,    // whether the diagnostic result should be visible to the member
        public ?string $narrativeHtml = null,
        public ?string $infoBadge = null,
    ) { }

    public function iconStyle(): string {
        return self::$RESULT_TYPES_ICON_STYLE[ $this->result ];
    }

    public function result(): string {
        return self::$RESULT_TYPES_TEXT[$this->result];
    }
}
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

namespace Tests;

use Illuminate\Support\ServiceProvider;

/**
 * Lets Dusk tests change configuration that is in files rather than in .env, for the web server they run.
 *
 * @see DuskTestCase::overrideServerConfig()
 */
class TestingConfigServiceProvider extends ServiceProvider
{
    public static function file(): string
    {
        return storage_path( 'framework/testing/config.json' );
    }

    #[\Override]
    public function register(): void
    {
        if( is_file( self::file() ) ) {
            config()->set( json_decode( (string)file_get_contents( self::file() ), true, 512, JSON_THROW_ON_ERROR ) );
        }
    }
}

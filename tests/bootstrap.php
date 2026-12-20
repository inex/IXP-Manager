<?php

declare(strict_types=1);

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

/*
 * PHPUnit bootstrap.
 *
 * phpunit.xml forces APP_ENV=testing, so Laravel loads .env.testing instead of a developer's .env.
 * Recreate it from the committed .env.ci at the start of every run, so each run starts from a clean
 * CI environment even if a previous run was interrupted while a test had modified it (see
 * tests/Trait/ModifiesEnv.php). .env.testing is gitignored; never edit it by hand.
 */

require __DIR__ . '/../vendor/autoload.php';

if( !copy( __DIR__ . '/../.env.ci', __DIR__ . '/../.env.testing' ) ) {
    fwrite( STDERR, "Could not create .env.testing from .env.ci\n" );
    exit( 1 );
}

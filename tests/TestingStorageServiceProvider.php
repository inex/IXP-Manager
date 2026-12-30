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
 * Gives the web server of the Dusk tests temporary storage for the document stores. It is registered by
 * tests/server.php only.
 *
 * These are the directories that Storage::fake() uses, so a test that fakes a disk sees the same files as the
 * server, starts with none, and never touches the documents of a developer's own installation.
 */
class TestingStorageServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        foreach( [ 'docstore', 'docstore_customers' ] as $disk ) {
            config()->set( "filesystems.disks.{$disk}.root", storage_path( "framework/testing/disks/{$disk}" ) );
        }
    }
}

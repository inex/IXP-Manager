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

namespace Tests\Console\Utils;

use Illuminate\Support\Carbon;
use IXP\Models\DocstoreFile;
use IXP\Models\DocstoreLog;
use Tests\TestCase;

/**
 * ExpungeLogsTest
 */
class ExpungeLogsTest extends TestCase
{
    /**
     * Downloads from more than six months ago are deleted, other than the first of each user for each file.
     */
    public function testOldDocumentDownloads(): void
    {
        Carbon::setTestNow( '2026-12-15 12:00:00' );

        $file  = DocstoreFile::findOrFail( 1 );
        $other = $file->replicate();
        $other->save();

        $admin = $this->getSuperUser()->id;
        $user  = $this->getCustUser()->id;

        $log = function( DocstoreFile $file, int $userId, string $at ): int {
            $log = new DocstoreLog( [ 'downloaded_by' => $userId ] );
            $log->created_at = $at;
            $file->logs()->save( $log );
            return $log->id;
        };

        $first      = $log( $file,  $admin, '2026-01-10 10:00:00' );
        $old        = $log( $file,  $admin, '2026-02-10 10:00:00' );
        $justOld    = $log( $file,  $admin, '2026-06-14 23:59:59' );
        $justRecent = $log( $file,  $admin, '2026-06-15 00:00:00' );
        $recent     = $log( $file,  $admin, '2026-12-01 10:00:00' );
        $firstUser  = $log( $file,  $user,  '2026-03-10 10:00:00' );
        $firstOther = $log( $other, $admin, '2026-04-10 10:00:00' );

        $this->artisan( 'utils:expunge-logs' )->assertSuccessful();

        $this->assertSame( [ $first, $justRecent, $recent, $firstUser, $firstOther ], DocstoreLog::orderBy( 'id' )->pluck( 'id' )->all() );
        $this->assertDatabaseMissing( 'docstore_logs', [ 'id' => $old ] );
        $this->assertDatabaseMissing( 'docstore_logs', [ 'id' => $justOld ] );

        // with --all, recent ones too
        $this->artisan( 'utils:expunge-logs --all' )->assertSuccessful();

        $this->assertSame( [ $first, $firstUser, $firstOther ], DocstoreLog::orderBy( 'id' )->pluck( 'id' )->all() );
    }
}

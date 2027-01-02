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

namespace Tests\Http;

use Illuminate\Support\Facades\Route;
use IXP\Models\Customer;
use IXP\Models\User;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\ViewSnapshot\SnapshotNormaliser;
use Tests\Http\ViewSnapshot\ViewSnapshotTestCase;

/**
 * While pages are being converted, there is a layout for Foil pages and one for Blade pages. They must be the same.
 */
class BladeLayoutTest extends ViewSnapshotTestCase
{
    #[Override]
    protected function skin(): ?string
    {
        return $this->providedData()[ 1 ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware( 'web' )->get( 'layout-test/{engine}', fn( string $engine ): string =>
            view()->file( __DIR__ . "/ViewSnapshot/views/layout-page.{$engine}.php" )->render()
        );
    }

    /**
     * @return array<string, array{string, ?string, string}>
     */
    public static function cases(): array
    {
        $cases = [];

        // each user, and something that is only in the menu they should get
        foreach( [ null, 'inex' ] as $skin ) {
            foreach( [
                'guest'                => 'Login',
                'custuser'             => 'My Peer to Peer Traffic',
                'associate'            => 'My Account',
                'custadmin'            => 'My Peer to Peer Traffic',
                'superuser'            => 'id="side-navbar"',
                'superuser, 2FA to do' => 'navbar',
                'during 2FA'           => 'Login|Logout',
            ] as $user => $contains ) {
                $cases[ $user . ( $skin ? ", {$skin} skin" : '' ) ] = [ $user, $skin, $contains ];
            }
        }

        return $cases;
    }

    #[DataProvider( 'cases' )]
    public function testBladeLayoutIsTheSameAsFoil( string $user, ?string $skin, string $contains ): void
    {
        $session = [ '_token' => self::CSRF_TOKEN ];

        if( $user === 'superuser, 2FA to do' ) {
            config( [ 'google2fa.enabled' => true, 'google2fa.ixpm_2fa_enforce_for_users' => User::AUTH_SUPERUSER ] );
        }

        if( $user !== 'guest' ) {
            $model = match( $user ) {
                'custadmin'               => $this->getCustAdminUser(),
                'custuser', 'associate'   => $this->getCustUser(),
                default                   => $this->getSuperUser(),
            };

            if( $user === 'associate' ) {
                $model->customer->forceFill( [ 'type' => Customer::TYPE_ASSOCIATE ] )->save();
            }

            if( $user === 'during 2FA' ) {
                $session[ '2fa-' . $model->id ] = true;
            }
        }

        $pages = [];

        foreach( [ 'foil', 'blade' ] as $engine ) {
            $started = time();
            $request = $this->withSession( $session );
            $page    = ( isset( $model ) ? $request->actingAs( $model ) : $request )->get( "layout-test/{$engine}" )->assertOk()->getContent();
            $pages[ $engine ] = new SnapshotNormaliser( $started, time(), base_path() )->normalise( $page, SnapshotNormaliser::MODE_HTML );
        }

        $this->assertMatchesRegularExpression( "#{$contains}#", $pages[ 'foil' ] );
        foreach( [ 'headers', 'page-header-preamble', 'page-header-postamble', 'content', 'scripts' ] as $section ) {
            $this->assertSame( 1, substr_count( $pages[ 'blade' ], "<i>\n{$section}\n</i>" ), $section );
        }

        $this->assertSame( $pages[ 'foil' ], $pages[ 'blade' ] );
    }
}

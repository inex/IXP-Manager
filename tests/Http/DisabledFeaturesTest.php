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

use Illuminate\Foundation\Application;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\Pages\PagesTestCase;

/**
 * Pages do not fail if an optional feature is disabled: its routes do not exist then, and so cannot be linked to.
 */
class DisabledFeaturesTest extends PagesTestCase
{
    private const array FEATURES = [
        'app-passwords', 'console-server-connection', 'cust-kit', 'docstore', 'docstore_customer', 'filtered-prefixes',
        'lg', 'logo', 'logs', 'peering-manager', 'peering-matrix', 'rs-filters', 'settings',
    ];

    /**
     * @return array<string, array{string, string}>
     */
    public static function features(): array
    {
        $cases = [];
        foreach( self::FEATURES as $feature ) {
            $cases[ $feature ] = [ $feature, '' ];
        }

        // INEX's skin has links of its own to these
        foreach( [ 'docstore', 'lg' ] as $feature ) {
            $cases[ "{$feature}, with the skin of INEX" ] = [ $feature, 'inex' ];
        }

        return $cases;
    }

    #[Override]
    protected function skin(): ?string
    {
        return $this->providedData()[ 1 ] ?: null;
    }

    #[Override]
    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        parent::postBootstrapLoadConfigurationHook( $app );
        $app[ 'config' ]->set( "ixp_fe.frontend.disabled.{$this->providedData()[ 0 ]}", true );
    }

    #[DataProvider( 'features' )]
    public function testPagesWithoutAFeature( string $feature, string $skin ): void
    {
        $failed = $seen = [];
        foreach( PagesTest::pages() as [ $user, $url ] ) {
            if( $user === 'guest' || $user === 'custuser' || preg_match( '#^/(admin/)?api/#', $url ) ) {
                continue;
            }

            // (one of each page is enough, e.g. not each customer)
            $page = $user . preg_replace( '/\d+/', '#', $url );
            if( isset( $seen[ $page ] ) ) {
                continue;
            }
            $seen[ $page ] = true;

            // (pages of the feature itself are not found, or redirect)
            $response = $this->actingAs( $this->user( $user ) )->get( $url );
            if( $response->getStatusCode() >= 500 ) {
                $failed[ "{$user} {$url}" ] = $response->exception?->getMessage();
            }
        }

        $this->assertSame( [], $failed, "With {$feature}" );
    }
}

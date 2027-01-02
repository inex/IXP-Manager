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

use IXP\Mail\User\UserCreated;
use IXP\Models\PatchPanelPort;
use IXP\Tasks\Rir\Generator as RirGenerator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\Pages\PagesTestCase;

/**
 * Pages and generated output with the skins that we ship, in resources/skins.
 */
class SkinPagesTest extends PagesTestCase
{
    /**
     * The skin for this case: the first element of every data set, or INEX's for the Letter of Agency.
     */
    #[Override]
    protected function skin(): ?string
    {
        return $this->providedData()[ 0 ] ?? 'inex';
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function pages(): array
    {
        $pages = [
            // skinned layout partials (header-documentation, footer-content) and dashboard-info
            [ 'inex', 'custuser', '/dashboard' ],
            [ 'inex', 'superuser', '/admin/dashboard' ],
            // skinned static content pages
            [ 'inex', 'guest', '/public-content/support' ],
            [ 'inex', 'custuser', '/content/1/misc-benefits' ],
            [ 'inex', 'custuser', '/content/1/grant-custuser' ],
            [ 'inex', 'custuser', '/content/1/port-security' ],
            [ 'inex', 'custuser', '/content/1/switches' ],
            [ 'inex', 'guest', '/content/members/0/list' ],
            [ 'inex', 'guest', '/api/v4/public/content/members/0/list.json' ],
            [ 'inex', 'custadmin', '/rs-filtering/5' ],
            [ 'example', 'superuser', '/content/members/3/lonap' ],
            [ 'example', 'superuser', '/content/members/3/json-example' ],
            // per-ASN route server filters (AS1213 is customer 2 in the CI fixture)
            [ 'docker', 'superuser', '/admin/api/v4/router/gen-config/b2-rs1-lan1-ipv4' ],
            [ 'docker', 'superuser', '/admin/api/v4/router/gen-config/b2-rs1-lan1-ipv6' ],
        ];

        $cases = [];
        foreach( $pages as [ $skin, $user, $url ] ) {
            $cases[ "{$skin} {$user} {$url}" ] = [ $skin, $user, $url ];
        }

        return $cases;
    }

    #[DataProvider( 'pages' )]
    public function testSkinnedPageLoads( string $skin, string $user, string $url ): void
    {
        $this->assertPageLoads( $user, $url );
    }

    /**
     * RIR objects that are only in INEX's skin.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function rirObjects(): array
    {
        return [
            'as-set-inex-connected' => [ 'inex', 'as-set-inex-connected', 'as-set:         AS-SET-INEX-CONNECTED' ],
            'as-set-inex-rs'        => [ 'inex', 'as-set-inex-rs', 'as-set:         AS-SET-INEX-RS' ],
            'autnum-as2128'         => [ 'inex', 'autnum-as2128', 'aut-num:        AS2128' ],
            'autnum-as43760'        => [ 'inex', 'autnum-as43760', 'aut-num:        AS43760' ],
        ];
    }

    #[DataProvider( 'rirObjects' )]
    public function testSkinnedRirObject( string $skin, string $object, string $firstLine ): void
    {
        $output = new RirGenerator( $object )->generate();

        $this->assertStringStartsWith( $firstLine . "\n", $output );
        $this->assertStringContainsString( "\nsource:         RIPE", $output );
    }

    public function testSkinnedLetterOfAgencyRenders(): void
    {
        $this->assertStringContainsString( 'INEX', view( 'patch-panel-port/loa', [ 'ppp' => PatchPanelPort::findOrFail( 2 ) ] )->render() );
    }

    /**
     * The labels in the welcome email to new users are bold, without a skin and with INEX's.
     *
     * (Markdown ignores the asterisks of bold text if there is a space just inside of them.)
     */
    #[DataProvider( 'welcomeEmailSkins' )]
    public function testWelcomeEmailLabels( string $skin ): void
    {
        $email = new UserCreated( $this->getCustUser() )->render();

        foreach( [ 'Website:', 'Username:', 'Password:' ] as $label ) {
            $this->assertMatchesRegularExpression( "#<strong[^>]*>{$label}</strong>#", $email );
        }
        $this->assertStringNotContainsString( '**', $email );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function welcomeEmailSkins(): array
    {
        return [ 'default' => [ '' ], 'inex' => [ 'inex' ] ];
    }
}

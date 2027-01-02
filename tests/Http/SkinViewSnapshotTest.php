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

use IXP\Models\PatchPanelPort;
use IXP\Tasks\Rir\Generator as RirGenerator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\ViewSnapshot\SnapshotNormaliser;
use Tests\Http\ViewSnapshot\ViewSnapshotTestCase;

/**
 * Snapshot tests of pages and generated output rendered with the skins shipped in resources/skins.
 *
 * IXP operators skin templates by placing their own copies under resources/skins/{skin}
 * (see https://docs.ixpmanager.org/latest/features/skinning/). The shipped skins are real
 * examples of what operators do: INEX's own skin overrides layout partials, the dashboard,
 * the Letter of Agency and RIR objects and adds static content pages; the docker skin adds
 * per-ASN route server filters; the example skin adds member content pages.
 *
 * These tests prove that skinned templates keep rendering, and keep rendering the same, while
 * the default templates around them change. Snapshots are in data/ci/known-good/views/skins/.
 * See ViewSnapshotTestCase for how snapshots are made deterministic and regenerated.
 */
class SkinViewSnapshotTest extends ViewSnapshotTestCase
{
    /**
     * The skin for this case: the first element of every data set, or INEX's for the LoA test.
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
    public function testSkinnedPageMatchesSnapshot( string $skin, string $user, string $url ): void
    {
        $this->assertUrlMatchesSnapshot( $user, $url, "skins/{$skin}/{$user}" );
    }

    /**
     * RIR objects that exist only in INEX's skin.
     *
     * @return array<string, array{string, string}>
     */
    public static function rirObjects(): array
    {
        $cases = [];
        foreach( [ 'as-set-inex-connected', 'as-set-inex-rs', 'autnum-as2128', 'autnum-as43760' ] as $object ) {
            $cases[ "inex {$object}" ] = [ 'inex', $object ];
        }

        return $cases;
    }

    #[DataProvider( 'rirObjects' )]
    public function testSkinnedRirObjectMatchesSnapshot( string $skin, string $object ): void
    {
        $started = time();
        $output  = new RirGenerator( $object )->generate();

        $this->assertMatchesSnapshot(
            new SnapshotNormaliser( $started, time(), base_path() )->normalise( $output, SnapshotNormaliser::MODE_EXACT ),
            "skins/{$skin}/rir/{$object}.txt",
        );
    }

    /**
     * INEX's skinned Letter of Agency (served as a PDF, so the HTML of its view is snapshotted).
     */
    public function testSkinnedLetterOfAgencyMatchesSnapshot(): void
    {
        $this->assertViewMatchesSnapshot( 'patch-panel-port/loa', [ 'ppp' => PatchPanelPort::findOrFail( 2 ) ],
            SnapshotNormaliser::MODE_HTML, 'skins/inex/templates/patch-panel-port_loa_2.html' );
    }
}

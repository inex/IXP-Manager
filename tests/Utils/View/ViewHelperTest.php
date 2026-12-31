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

namespace Tests\Utils\View;

use Foil\Engine;
use Illuminate\Support\Facades\Blade;
use IXP\Utils\View\ViewHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ViewHelperTest extends TestCase
{
    /**
     * @return array<string, array{string|int|bool|null, string, string}>
     */
    public static function values(): array
    {
        return [
            'null'           => [ null, '', '' ],
            'empty'          => [ '', '', '' ],
            'false'          => [ false, '', '' ],
            'number'         => [ 65536, '65536', '65536' ],
            'plain'          => [ 'Az09,._', 'Az09,._', 'Az09,._' ],
            'script'         => [ '</script>"\'&', '\x3C\x2Fscript\x3E\x22\x27\x26', '&lt;&#x2F;script&gt;&quot;&#x27;&amp;' ],
            'spaces'         => [ "a b\n\t\\", 'a\x20b\x0A\x09\x5C', 'a&#x20;b&#x0A;&#x09;&#x5C;' ],
            'dash'           => [ 'a-b', 'a\x2Db', 'a-b' ],
            'backtick'       => [ '`${x}`', '\x60\x24\x7Bx\x7D\x60', '&#x60;&#x24;&#x7B;x&#x7D;&#x60;' ],
            'accents'        => [ "Dún €", 'D\u00FAn\x20\u20AC', 'D&#xFA;n&#x20;&#x20AC;' ],
            'line separator' => [ "\u{2028}", '\u2028', '&#x2028;' ],
            'control'        => [ "\x01", '\x01', '&#xFFFD;' ],
        ];
    }

    /**
     * The escaping is the same as that of Foil, which it replaces.
     */
    #[DataProvider( 'values' )]
    public function testEscaping( string|int|bool|null $value, string $js, string $attr ): void
    {
        $this->assertSame( $js, ViewHelper::js( $value ) );
        $this->assertSame( $attr, ViewHelper::attr( $value ) );

        $path = tempnam( sys_get_temp_dir(), 'foil' );
        file_put_contents( $path, "<?= \$t->ee( \$t->data()[ 'value' ], 'js' ) ?>|<?= \$t->ee( \$t->data()[ 'value' ], 'attr' ) ?>" );

        try {
            $this->assertSame( "{$js}|{$attr}", resolve( Engine::class )->render( $path, [ 'value' => $value ] ) );
        } finally {
            unlink( $path );
        }
    }

    /**
     * Foil got these wrong: it wrote \uD83DDE00 for the first, and had an exception for the second.
     */
    public function testEscapingOfUnusualText(): void
    {
        $this->assertSame( '\uD83D\uDE00', ViewHelper::js( "\u{1F600}" ) );
        $this->assertSame( '&#x1F600;', ViewHelper::attr( "\u{1F600}" ) );
        $this->assertSame( 'a\x3Fb', ViewHelper::js( "a\xFFb" ) );
        $this->assertSame( 'a&#x3F;b', ViewHelper::attr( "a\xFFb" ) );
    }

    public function testHelpersAreAvailableInBlade(): void
    {
        $this->assertSame( 'AS65536|1 Gbits|BLACKHOLE|a\@b|', Blade::render(
            "{!! ViewHelper::asNumber( 65536 ) !!}|{{ ViewHelper::scaleBits( 1000000000, 0 ) }}|{{ BirdHelper::translateBgpCommunity( '65535:666' )[ 0 ] }}|{!! GrapherHelper::escapeCommunityForMrtg( 'a@b' ) !!}|{!! AlertContainer::html() !!}"
        ) );
    }
}

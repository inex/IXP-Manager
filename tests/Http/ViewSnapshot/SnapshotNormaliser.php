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

namespace Tests\Http\ViewSnapshot;

/**
 * Normalises rendered output so that view snapshots compare only what matters.
 *
 * Three modes:
 *
 * - exact: generated configuration and other text output (router, MRTG, Nagios, DNS, ...).
 *   Only wall-clock values are replaced. Every other byte, including whitespace, must match.
 * - html: rendered pages. Wall-clock values are replaced, whitespace is collapsed and each
 *   tag starts a new line, so the snapshot diffs are readable. Whitespace differences between
 *   Foil and Blade (Blade keeps the newline after an echo, raw PHP drops it) are not reported.
 * - json: JSON responses that carry rendered HTML. Pretty-printed, with HTML values in html mode.
 *
 * Wall-clock values are the only non-deterministic content: legacy code calls date(), time()
 * and microtime() directly, which the test's frozen Carbon time does not affect. They are
 * found by value (today's date, and any timestamp within the window in which the request ran), not by pattern,
 * so dates that come from the database are never masked.
 */
final class SnapshotNormaliser
{
    public const string MODE_EXACT = 'exact';
    public const string MODE_HTML  = 'html';
    public const string MODE_JSON  = 'json';

    /**
     * @param int $requestStarted Unix time (whole seconds) just before the request was made
     * @param int $requestEnded   Unix time (whole seconds) just after the request returned
     */
    public function __construct(
        private readonly int $requestStarted,
        private readonly int $requestEnded,
        private readonly string $basePath,
    ) {
    }

    public function normalise( string $content, string $mode ): string
    {
        $content = $this->replaceVolatileValues( $content );

        return match( $mode ) {
            self::MODE_EXACT => $content,
            self::MODE_HTML  => $this->normaliseHtml( $content ),
            self::MODE_JSON  => $this->normaliseJson( $content ),
        };
    }

    /**
     * Replace values that change on every run, or between machines.
     */
    private function replaceVolatileValues( string $content ): string
    {
        // absolute paths differ between developer machines and CI
        $content = str_replace( $this->basePath, '{base_path}', $content );

        // wall-clock time: any second in the window in which the request ran
        for( $second = $this->requestStarted - 1; $second <= $this->requestEnded + 1; $second++ ) {
            $content = str_replace( date( 'Y-m-d H:i:s', $second ), '{wall_clock}', $content );
            // microtime() as a float, e.g. the page render time in the footer (APPLICATION_STARTTIME is 0 in tests)
            $content = preg_replace( '/\b' . $second . '\.\d+/', '{wall_clock_float}', $content );
            // time() as an integer, e.g. a DNS zone serial
            $content = preg_replace( '/\b' . $second . '\b/', '{wall_clock_epoch}', $content );
        }

        // today's date, e.g. the first line of a new note, or "today" for a date input
        foreach( array_unique( [ date( 'Y-m-d', $this->requestStarted ), date( 'Y-m-d', $this->requestEnded ) ] ) as $today ) {
            // as it is, and as Foil escapes it for JavaScript
            $content = str_replace( [ $today, str_replace( '-', '\\x2D', $today ) ], '{today}', $content );
        }

        // durations measured with microtime(), e.g. "### Generation time: 0.017266 secs" in MRTG configuration
        $content = preg_replace( '/(Generation time:\s+)[0-9.]+(\s+secs)/', '$1{duration}$2', $content );

        // the settings page shows the modification time of the .env file
        $content = preg_replace( '#(<code>\.env</code> last modified: )[^<]+#', '$1{file_mtime}', $content );

        return $content;
    }

    /**
     * Collapse whitespace and put each tag on its own line.
     */
    private function normaliseHtml( string $html ): string
    {
        $html = preg_replace( '/\s+/u', ' ', $html );
        $html = preg_replace( '/\s*(<[^>]*>)\s*/u', "\n$1\n", $html );
        $html = preg_replace( "/\n+/", "\n", $html );

        return trim( $html ) . "\n";
    }

    /**
     * Pretty-print JSON, normalising any string value that contains HTML.
     */
    private function normaliseJson( string $json ): string
    {
        $data = json_decode( $json, true, 512, JSON_THROW_ON_ERROR );

        array_walk_recursive( $data, function( mixed &$value ): void {
            if( is_string( $value ) && str_contains( $value, '<' ) ) {
                $value = $this->normaliseHtml( $value );
            }
        } );

        return json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR ) . "\n";
    }
}

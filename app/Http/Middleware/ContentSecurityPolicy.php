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

namespace IXP\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tell browsers to only run scripts that are ours, so that one that someone manages to put in a page does nothing.
 *
 * Scripts in a template need nonce="{{ Vite::cspNonce() }}". See config/ixp.php, 'content_security_policy'.
 */
final class ContentSecurityPolicy
{
    private const array HEADERS = [ 'enforce' => 'Content-Security-Policy', 'report' => 'Content-Security-Policy-Report-Only' ];

    /**
     * Pages of packages, with scripts of their own. Only superusers can open them.
     */
    private const array EXCLUDED = [ 'telescope', 'telescope/*', '_debugbar/*' ];

    /**
     * @param Closure(Request): Response $next
     */
    public function handle( Request $r, Closure $next ): Response
    {
        $header = self::HEADERS[ config( 'ixp.content_security_policy.mode' ) ] ?? null;

        if( $header === null || $r->is( self::EXCLUDED ) ) {
            return $next( $r );
        }

        // also puts it on the tags of @vite()
        $nonce    = Vite::useCspNonce();
        $response = $next( $r );

        // Laravel's own page for an error, when debugging, has scripts of its own
        $isDebugPage = $response->isServerError() && config( 'app.debug' );

        if( !$isDebugPage && str_contains( (string)$response->headers->get( 'Content-Type' ), 'text/html' ) ) {
            $response->headers->set( $header, $this->policy( $nonce ) );
        }

        return $response;
    }

    private function policy( string $nonce ): string
    {
        $extra = $this->extraSources();

        // while developing, from the server of `npm run dev`
        $vite = Vite::isRunningHot() ? [ $hot = rtrim( file_get_contents( Vite::hotFile() ) ?: '' ), preg_replace( '/^http/', 'ws', $hot ) ] : [];

        $directives = [
            'default-src'     => [ "'self'" ],
            'script-src'      => [ "'self'", "'nonce-{$nonce}'", ...$vite, ...$extra ],
            'connect-src'     => [ "'self'", ...$vite, ...$extra ],
            // style="..." is in many places, and can do far less harm than a script
            'style-src'       => [ "'self'", "'unsafe-inline'", ...$vite, ...$extra ],
            'font-src'        => [ "'self'", 'data:', ...$vite, ...$extra ],
            // logos, and maps of traffic, can be on any other site
            'img-src'         => [ "'self'", 'data:', 'blob:', 'https:', 'http:' ],
            'frame-src'       => [ "'self'", 'https:', 'http:' ],
            'frame-ancestors' => [ config( 'ixp.content_security_policy.frame_ancestors' ) ],
            'form-action'     => [ "'self'" ],
            'base-uri'        => [ "'self'" ],
            'object-src'      => [ "'none'" ],
        ];

        return implode( '; ', array_map( fn( string $name, array $sources ): string => $name . ' ' . implode( ' ', $sources ), array_keys( $directives ), $directives ) );
    }

    /**
     * What an IXP allows as well, without anything that would change the rest of the policy.
     *
     * @return list<string>
     */
    private function extraSources(): array
    {
        $sources = preg_split( '/[\s,]+/', config( 'ixp.content_security_policy.extra_sources' ), -1, PREG_SPLIT_NO_EMPTY ) ?: [];

        return array_values( preg_grep( "#^((https?|wss?)://[\w.*:/-]+|'sha(256|384|512)-[\w+/=-]+')$#", $sources ) ?: [] );
    }
}

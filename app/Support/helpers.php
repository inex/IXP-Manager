<?php

/*
 * Copyright (C) 2009 - 2020 Internet Neutral Exchange Association Company Limited By Guarantee.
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

/**
 * Helper functions
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @copyright  Copyright (C) 2009 - 2020 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */

use IXP\Exceptions\GeneralException;

if( !function_exists( 'resolve_dns_a' ) )
{
    /**
     * Do a DNS A record lookup on a hostname
     *
     * @param string $hostname
     *
     * @return string|null The IP address or null
     */
    function resolve_dns_a( string $hostname ): ?string
    {
        $a = dns_get_record( $hostname, DNS_A );

        if( empty( $a ) ){
            return null;
        }
        return $a[0]['ip'];
    }
}

if( !function_exists( 'resolve_dns_aaaa' ) )
{
    /**
     * Do a DNS AAAA record lookup on a hostname
     *
     * @param string $hostname
     *
     * @return string|null The IP address or null
     */
    function resolve_dns_aaaa( string $hostname ): ?string
    {
        $a = dns_get_record( $hostname, DNS_AAAA );

        if( empty( $a ) ){
            return null;
        }
        return $a[0]['ipv6'];
    }
}

if( !function_exists( 'ixp_min_auth' ) )
{
    /**
     * Check is a logged/public user meets the minimum authentication level provided
     *
     * @param int $minAuth
     *
     * @return bool
     */
    function ixp_min_auth( int $minAuth ): bool
    {
        if( Auth::check() ) {
            /** @var IXP\Models\User $us */
            $us = Auth::getUser();

            return $us->privs() >= $minAuth;
        }
        return $minAuth === 0;
    }
}

if( !function_exists( 'ixp_get_client_ip' ) )
{
    /**
     * Try to get the clients real IP address even when behind a proxy.
     *
     * Source: https://stackoverflow.com/questions/33268683/how-to-get-client-ip-address-in-laravel-5/41769505#41769505
     *
     * @return string|null
     */
    function ixp_get_client_ip(): null|string
    {
        // look for public:
        foreach( [ 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' ] as $key ) {
            if( array_key_exists( $key, $_SERVER ) === true ) {
                $value = (string)$_SERVER[ $key ];
                foreach( explode(',', $value ) as $ip ) {
                    $ip = trim( $ip );
                    if( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) !== false ) {
                        return $ip;
                    }
                }
            }
        }

        // accept private:
        foreach( [ 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' ] as $key ) {
            if( array_key_exists( $key, $_SERVER ) === true ) {
                $value = (string)$_SERVER[ $key ];
                foreach( explode(',', $value ) as $ip ) {
                    $ip = trim( $ip );
                    if( filter_var( $ip, FILTER_VALIDATE_IP ) !== false ) {
                        return $ip;
                    }
                }
            }
        }

        if( request() && request()->getClientIp() ) {
            return request()->getClientIp();
        }
        return '';
    }
}

// Many development environments do not have the php_rrd extension and this
// simple allows the dev system to return a blank graph.
if( !function_exists( 'rrd_graph' ) )
{
    /**
     * @psalm-return array<never, never>
     */
    function rrd_graph( $a, $b ): array { return []; }
}


/**
 *  Originally copied as is from https://github.com/parsedown/laravel
 *  on 21 Apr 2024 as that repo has switched to read-only and was
 *  marked as no longer supported. MIT licensed.
 *
 * @param ?string $value
 * @param ?bool $inline
 * @return Parsedown|string
 */
function parsedown(?string $value = null, ?bool $inline = null): Parsedown|string
{
    /**
     * @var Parsedown $parser
     */
    $parser = app('parsedown');

    if (!func_num_args()) {
        return $parser;
    }

    if (is_null($inline)) {
        $inline = config('parsedown.inline');
    }

    if ($inline) {
        return $parser->line($value);
    }

    return $parser->text($value);
}

if( !function_exists( 'app_env_is' ) )
{
    function app_env_is( string $env ): bool
    {
        return config('app.env') === $env;
    }
}

if( !function_exists( 'schedule_jitter' ) )
{
    /**
     * Schedule jitter returns a random number between 0-255
     *
     * This function uses the hash of the app.key config value to generate a
     * random jitter value (from 0-255) for scheduling tasks.
     *
     * app.key is 1) required by each installation; 2) kept constant; and 3) and a fairly small volume of data to hash.
     *
     * @return int
     */
    function schedule_jitter(): int
    {
        $byte = hash( 'sha256', config( 'app.key' ), true )[0];
        return unpack( "C", $byte )[1];
    }
}

if( !function_exists( 'base62_encode' ) )
{
    /**
     * Base62 encode a number
     *
     * Base62 encoding transforms numerical data into a more compact and URL-friendly string by mapping
     * it to a character set comprising digits (0-9), uppercase letters (A-Z), and lowercase letters
     * (a-z). This character set totals 62 unique symbols.
     *
     * @param int $num
     * @return string
     */
    function base62_encode( int $num ): string
    {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $r = '';
        while( $num > 0 ) {
            $r = $chars[$num % 62] . $r;
            $num = intdiv($num, 62);
        }
        return str_pad($r, 6, '0', STR_PAD_LEFT);
    }
}


if( !function_exists( 'base62_decode' ) )
{
    /**
     * Base62 decode a number
     *
     * Base62 encoding transforms numerical data into a more compact and URL-friendly string by mapping
     * it to a character set comprising digits (0-9), uppercase letters (A-Z), and lowercase letters
     * (a-z). This character set totals 62 unique symbols.
     *
     * @param string $base62
     * @return int
     */
    function base62_decode( string $str ): int
    {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charsMap = array_flip(str_split($chars));
        $num = 0;
        foreach( str_split($str) as $char ) {
            $num = ($num * 62) + $charsMap[$char];
        }
        return $num;
    }
}


if( !function_exists( 'documentation_url' ) ) {
    /**
     * Generate a link to the IXP Manager documentation.
     *
     * This takes a path, and builds the complete URL using the base url from configuration.
     *
     * @param string $path
     * @return string
     */
    function documentation_url( string $path ): string
    {
        return rtrim( config( 'ixp_fe.documentation.base_url' ), "/" ) . "/" . ltrim( $path, '/' );
     }
}

if( !function_exists( 'settings_ui_url' ) ) {
    /**
     * Generate a link to the settings management page
     *
     * A panel can be provided, sending user to the relevant group of settings.
     * An optional field may also be provided, taking the user directly to the relevant field.
     *
     * @param string $panel
     * @param ?string $field
     * @return string
     *
     * @throws GeneralException
     */
    function settings_ui_url( string $panel, ?string $field = null ): string
    {
        if( !config()->has( 'ixp_fe_settings.panels.' . $panel ) ) {
            throw new GeneralException( "Panel [$panel] not defined" );
        } else if( $field && !config()->has( 'ixp_fe_settings.panels.' . $panel . '.fields.' . $field )) {
            throw new GeneralException( "Field [$field] not defined on panel [$panel]" );
        }

        return route( 'settings@index', [ 'tab' => $panel ] ) . ( $field ? "#" . $field : '' );
    }
}

if( !function_exists( 'ixp_manager_website_url' ) ) {
    /**
     * Generate a link to the IXP Manager documentation.
     *
     * This takes a path, and builds the complete URL using the base url from configuration.
     *
     * @param string $path
     * @return string
     */
    function ixp_manager_website_url( string $path ): string
    {
        return rtrim( config( 'ixp_api.ixp-manager-dotorg.base_url' ), "/" ) . "/" . ltrim( $path, '/' );
    }
}
if( !function_exists( '__c' ) ) {
    /**
     * Translate a string containing the configurable member / customer noun.
     *
     * Each IXP chooses whether its participants are called 'members' or
     * 'customers' (IXP_FE_FRONTEND_CUSTOMER_* / config('ixp_fe.lang.customer')).
     * Before translation those nouns were concatenated into English sentences:
     *
     *     ucfirst( config( 'ixp_fe.lang.customer.one' ) ) . ' Details'
     *
     * That cannot be translated. The translator never sees the whole sentence,
     * and languages that need an article or agreement around the noun - French
     * among them - cannot express it by substitution alone.
     *
     * This wraps __() and supplies the noun as placeholders, so the call site
     * is a single translatable sentence:
     *
     *     __c( ':Customer Details' )
     *
     * Placeholders provided:
     *
     *     :customer        one         (member)
     *     :customers       many        (members)
     *     :customerOwner   possessive  (member's)
     *     :customerOwners  possessive  (members')
     *
     * Laravel derives the capitalised forms itself, so :Customer and :CUSTOMER
     * also work. Pass $replace for any further placeholders the string needs.
     *
     * The nouns come from configuration and are not escaped. Escape the result
     * at the call site ($t->ee()), as for any other text. A string that carries
     * markup of its own (<br>, or HTML in a $replace value) cannot be escaped
     * as a whole: pass $escape = true and only the nouns are escaped.
     *
     * @param string $key      the English source string, and the translation key
     * @param array  $replace  further placeholders
     * @param bool   $escape   HTML-escape the nouns
     *
     * @return string
     */
    function __c( string $key, array $replace = [], bool $escape = false ): string
    {
        $t    = app( 'translator' );
        $lang = config( 'ixp_fe.lang.customer' );

        // The configured nouns are English ('member' / 'customer'), so they
        // are themselves translated before being substituted. A French user of
        // an IXP configured as 'member' sees 'membre'; one configured as
        // 'customer' sees 'client'. Untranslated, they fall back to the
        // configured English, as everything else does.
        //
        // Resolved via the translator directly rather than __(): this is a
        // forwarder, so its $key is never a literal and lang:extract would
        // otherwise report it as an unextractable call site.
        $nouns = [
            'customerOwners' => $t->get( $lang[ 'owners' ] ),
            'customerOwner'  => $t->get( $lang[ 'owner' ] ),
            'customers'      => $t->get( $lang[ 'many' ] ),
            'customer'       => $t->get( $lang[ 'one' ] ),
        ];

        if( $escape ) {
            $nouns = array_map( fn( $noun ) => e( $noun ), $nouns );
        }

        $line = $t->get( $key, array_merge( $nouns, $replace ) );

        // get() returns an array when the key names a whole translation file
        // (e.g. 'validation'), which is never what a caller of this wants:
        return is_string( $line ) ? $line : $key;
    }
}

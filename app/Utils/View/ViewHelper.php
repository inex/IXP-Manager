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

namespace IXP\Utils\View;

use Countries;
use Illuminate\Support\Facades\Auth;
use IXP\Models\Customer;
use IXP\Models\User;
use IXP\Services\Auth\Google2FAAuthenticator;

/**
 * Functions for templates
 *
 * In Blade, use them as ViewHelper::asNumber( ... ). Foil templates get them through IXP\Utils\Foil\Extensions\IXP.
 */
class ViewHelper
{
    /**
     * Max file upload size
     *
     * Inspired by: http://stackoverflow.com/questions/13076480/php-get-actual-maximum-upload-size
     *
     * @return string
     */
    public static function maxFileUploadSize(): string
    {
        static $max_size = null;

        $parseSize = function( string $size ): float {
            $unit = preg_replace( '/[^bkmgtpezy]/i', '', $size ); // Remove the non-unit characters from the size.
            $size = (float) preg_replace( '/[^0-9\.]/',      '', $size ); // Remove the non-numeric characters from the size.

            if( $unit ) {
                // Find the position of the unit in the ordered string which is the power of magnitude to multiply a kilobyte by.
                /** @psalm-suppress InvalidLiteralArgument - we intend the literal argument here */
                return round( $size * ( 1024 ** stripos( 'bkmgtpezy', $unit[0] ) ) );
            }

            return round( $size * 1 );
        };

        if( $max_size === null ) {
            $max_size = $parseSize( ini_get('post_max_size') );

            // If upload_max_size is less, then reduce. Except if upload_max_size is
            // zero, which indicates no limit.
            $upload_max = $parseSize( ini_get('upload_max_filesize') );
            if ($upload_max > 0 && $upload_max < $max_size) {
                $max_size = $upload_max;
            }
        }

        return str_replace( '.00', '', self::scaleFilesize( (int)$max_size ) );
    }

    /**
     * Scale function
     *
     * This function will scale a number to (for example for traffic
     * measured in bits/second) to Kbps, Mbps, Gbps or Tbps; or data.
     * measured in bytes to KB, MB, GB or TB.
     *
     * Valid string formats ($strFormats) and what they return are:
     *    bytes               => Bytes, KBytes, MBytes, GBytes, TBytes
     *    pkts / errs / discs => pps, Kpps, Mpps, Gpps, Tpps
     *    bits / *            => bits, Kbits, Mbits, Gbits, Tbits
     *
     * Valid return types ($format) are:
     *    0 => fully formatted and scaled value. E.g.  12,354.235 Tbits
     *    1 => scaled value without string. E.g. 12,354.235
     *    2 => just the string. E.g. Tbits
     *
     * @param float  $v          The value to scale
     * @param string $format     The format to sue (as above: bytes / pkts / errs / etc )
     * @param int    $decs       Number of decimals after the decimal point. Defaults to 3.
     * @param int    $returnType Type of string to return. Valid values are listed above. Defaults to 0.
     *
     * @return string            Scaled / formatted number / type.
     */
    private static function scale( float $v, string $format, int $decs = 3, int $returnType = 0 ): string
    {
        if( $format === 'bytes' ) {
            $formats = [
                'Bytes', 'KBytes', 'MBytes', 'GBytes', 'TBytes'
            ];
        } else if( in_array( $format, [ 'pkts', 'errs', 'discs', 'bcasts' ] ) ) {
            $formats = [
                'pps', 'Kpps', 'Mpps', 'Gpps', 'Tpps'
            ];
        } else if( $format === 'speed' ) {
            $formats = [
                'Mbps', 'Gbps', 'Tbps'
            ];
        } else {
            $formats = [
                'bits', 'Kbits', 'Mbits', 'Gbits', 'Tbits'
            ];
        }

        $num_formats = count( $formats );
        for( $i = 0; $i < $num_formats; $i++ ) {
            $format = $formats[ $i ];
            if( ( $v / 1000.0 < 1.0 ) || ( $num_formats === $i + 1 ) ) {
                if( $returnType === 0 ) {
                    return number_format( $v, $decs ) . ' ' . $format;
                }

                if( $returnType === 1 ) {
                    return number_format( $v, $decs );
                }

                return $format;
            }

            $v /= 1000.0;
        }

        return (string)$v;
    }

    /**
     * See scale above
     * @param float $v
     * @param int $decs
     *
     * @return string
     */
    public static function scaleBits( float $v, int $decs = 3 ): string
    {
        return self::scale( $v, 'bits', $decs );
    }

    /**
     * See scale above
     * @param float $v
     * @param int $decs
     *
     * @return string
     */
    public static function scaleSpeed( float $v, int $decs = 0 ): string
    {
        return self::scale( $v, 'speed', $decs );
    }


    /**
     * See scale above
     * @param float $v
     * @param int $decs
     *
     * @return string
     */
    public static function scaleBytes( float $v, int $decs = 3 ): string
    {
        return self::scale( $v, 'bytes', $decs );
    }

    /**
     * Scale a size in bytes in human style filesize
     *
     * @param int  $bytes          The value to scale
     *
     * @return string Scaled / formatted number / type.
     */
    public static function scaleFilesize( int $bytes ): string
    {
        if( $bytes >= 1073741824 ) {
            return number_format( $bytes / 1073741824, 2 ) . ' GB';
        }

        if( $bytes >= 1048576 ) {
            return number_format( $bytes / 1048576, 2 ) . ' MB';
        }

        if( $bytes >= 1024 ) {
            return number_format( $bytes / 1024, 2 ) . ' KB';
        }

        return $bytes . ' bytes';
    }


    /**
    * Soft wrap
    *
    * Print an array of data separated by $elementSeparator within the same line and only
    * print $perline elements per line terminated each line with $lineEnding (and an implicit \n).
    *
    * Set $indent to indent //subsequent// lines (i.e. not the first)
    *
    * @param array  $data
    * @param int    $perline
    * @param string $elementSeparator
    * @param string $lineEnding
    * @param int    $indent
    * @param int    $pad
     *
    * @return string            Scaled / formatted number / type.
    */
    public static function softwrap( array $data, int $perline, string $elementSeparator, string $lineEnding, int $indent = 0, int $pad = 0, string $terminator = "" ): string
    {
        if( !( $cnt = count( $data ) ) ) {
            return '' . $terminator;
        }

        $itrn = 0;
        $str  = '';

        foreach( $data as $d ) {
            if( $itrn === $cnt ) {
                break;
            }

            if( $itrn === 0 && $cnt > 1 && $perline === 1 ) {
                $str .= $d . $lineEnding . "\n" . str_repeat(' ', $indent);
            } else if( ($itrn+1) !== $cnt && ($itrn+1) % $perline !== 0 ) {
                $str .= str_pad( $d . $elementSeparator, $pad );
            } else if( $itrn > 0 && ($itrn+1) !== $cnt && ($itrn+1) % $perline == 0 ) {
                $str .= $d . $lineEnding . "\n" . str_repeat( ' ', $indent );
            } else {
                $str .= $d;
            }

            $itrn++;
        }
        
        $str .= str_contains( $str, "\n" ) && $terminator != "" ? "\n$terminator" : $terminator;

        return $str;
    }


    /**
     * Get a consistent hostname for a given member VLAN interface
     *
     * @param string $abbreviatedName Customer's abbreviated name
     * @param int    $asn             Customer's ASN
     * @param int    $protocol        Protocol
     * @param int    $vlanid          VLAN ID
     * @param int    $vliid           VLAN Interface ID
     *
     * @return string
     */
    public static function nagiosHostname( string $abbreviatedName, int $asn, int $protocol, int $vlanid, int $vliid ): string
    {
        return preg_replace( '/[^a-zA-Z0-9]/', '-', strtolower( $abbreviatedName ) ) . '-as' . $asn . '-ipv' . $protocol . '-vlanid' . $vlanid . '-vliid' . $vliid;
    }

    /**
     * Checks if reseller mode is enabled.
     *
     * To enable reseller mode set the env variable IXP_RESELLER_ENABLED
     *
     * @see https://docs.ixpmanager.org/latest/features/reseller/
     *
     * @return bool
     */
    public static function resellerMode(): bool
    {
        return config( 'ixp.reseller.enabled', false );
    }

    /**
     * Checks if logo management is enabled
     *
     * To enable logos in the UI set IXP_FE_FRONTEND_DISABLED_LOGO=false in .env
     *
     * @return bool
     */
    public static function logoManagementEnabled(): bool
    {
        /** @psalm-suppress RedundantCast */
        return !config( 'ixp_fe.frontend.disabled.logo' );
    }

    /**
     * Checks if as112 is activated in the UI.
     *
     * To disable as112 in the UI set the env variable IXP_AS112_UI_ACTIVE
     *
     * @see https://docs.ixpmanager.org/latest/features/as112/
     *
     * @return bool
     */
    public static function as112UiActive(): bool
    {
        return config( 'ixp.as112.ui_active', false );
    }

    /**
     * A link that looks up an AS number, and shows what is known about it in a dialog.
     *
     * @param  int    $asn      The AS number
     * @param  bool   $addAs    Do we need to add AS?
     *
     * @return string
     */
    public static function asNumber( $asn, $addAs = true ): string
    {
        if( Auth::check() && $asn ) {
            return '<a href="#ixpm-asnumber-' . $asn . '" data-ixp-asn="' . $asn . '">' . ( $addAs ? 'AS' : '' ) . $asn . '</a>';
        }

        return ( $addAs ? 'AS' : '' ) . $asn;
    }

    /**
     * A link that looks up an IP prefix, and shows what is known about it in a dialog.
     *
     * @param $prefix
     * @param bool $subnet
     *
     * @return string
     */
    public static function whoisPrefix( $prefix, $subnet = true ): string
    {
        if( Auth::check() && $prefix ) {
            return '<a href="#ixpm-prefix-whois-' . md5($prefix) . '" data-ixp-prefix="' . e( $prefix, false ) . '">' . $prefix . '</a>';
        }

        return $prefix;
    }

    /**
     * Takes a URL with https://xxx/ and returns xxx
     *
     * @param  string $url      The URL
     * @return string
     */
    public static function nakedUrl( string $url ): string
    {
        $url = preg_replace( '/^http[s]?:\/\//', '', $url );
        return preg_replace( '/\/$/', '', $url ) ?? '';
    }

    /**
     * Return true if the user is not required to enter a 2FA token.
     * (no 2FA setup, or they have already done so)
     */
    public static function isNotPending2FA( User $user ): bool
    {
        $authenticator = new Google2FAAuthenticator( request() );

        return !$user->user2FA || !$user->user2FA->isEnabled() || $authenticator->canPassWithoutOtp();
    }


    /**
     * Get an array of countries for a select dropdown.
     *
     * @return array in form [ISO 2-letter Code] => "Name"
     */
    public static function getCountriesSelection(): array {
        $countries = Countries::getList();
        $list = [];
        foreach($countries as $country) {
            $list[$country['iso_3166_2']] = $country['name'];
        }
        return $list;
    }

    /**
     * Create an option list for a select input element
     *
     * @return array
     */
    public static function getSelectOptions( string $model, string $key, string $value  ): array {

        /** @var \Illuminate\Database\Eloquent\Model $model */
        return $model::select( $key, $value )->pluck( $value, $key )->toArray();
    }

    /**
     * Convert an key=>value array to a format for Former
     * @param array $array
     * @return array
     */
    public static function mapToSelectOptions( array $array ): array
    {
        $list = [];
        foreach( $array as $k => $v ) {
            $list[] = ['id' => $k, 'text' => $v];
        }
        return $list;
    }

    /**
     * Whether the customer is billed by a reseller
     */
    public static function isBilledByReseller( Customer $customer ): bool
    {
        return $customer->isBilledByReseller();
    }

    /**
     * Whether the customer is billed by the IXP
     */
    public static function isBilledByIXP( Customer $customer ): bool
    {
        return !self::isBilledByReseller( $customer );
    }

    /**
     * Escape a value for use inside a quoted JavaScript string.
     *
     * Prefer Laravel's Js::from(), which adds the quotes itself, in new code.
     */
    public static function js( string|int|float|bool|null $value ): string
    {
        return (string)preg_replace_callback( '/[^a-z0-9,._]/iu', function( array $match ): string {
            if( strlen( $match[ 0 ] ) === 1 ) {
                return sprintf( '\\x%02X', ord( $match[ 0 ] ) );
            }

            // characters outside the basic multilingual plane are two UTF-16 code units
            return '\\u' . implode( '\\u', str_split( strtoupper( bin2hex( mb_convert_encoding( $match[ 0 ], 'UTF-16BE', 'UTF-8' ) ) ), 4 ) );
        }, mb_scrub( (string)$value, 'UTF-8' ) );
    }

    /**
     * Escape a value for use in an HTML attribute, including one without quotes.
     *
     * {{ }} is enough for a quoted attribute in new code.
     */
    public static function attr( string|int|float|bool|null $value ): string
    {
        return (string)preg_replace_callback( '/[^a-z0-9,.\-_]/iu', function( array $match ): string {
            $code = mb_ord( $match[ 0 ], 'UTF-8' );

            return match( true ) {
                in_array( $match[ 0 ], [ '"', '&', '<', '>' ], true )                                         => htmlspecialchars( $match[ 0 ], ENT_COMPAT ),
                // characters that are not defined in HTML
                ( $code <= 0x1f && !in_array( $code, [ 9, 10, 13 ], true ) ) || ( $code >= 0x7f && $code <= 0x9f ) => '&#xFFFD;',
                $code > 0xff                                                                                  => sprintf( '&#x%04X;', $code ),
                default                                                                                       => sprintf( '&#x%02X;', $code ),
            };
        }, mb_scrub( (string)$value, 'UTF-8' ) );
    }
}

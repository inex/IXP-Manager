<?php

/*
 * Copyright (C) 2009 - 2019 Internet Neutral Exchange Association Company Limited By Guarantee.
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

return [

    /*
    | IXP Configuration
    */

    /* ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
    ;;
    ;; Enables reseller mode
    ;;
    ;; See: https://docs.ixpmanager.org/latest/features/reseller/
    ;;
    ;; */
    'reseller' => [
        'enabled' => (bool) env( 'IXP_RESELLER_ENABLED', false ),

        // If reseller mode enabled and this is set to true then super admin or customer itself
        // can not add/change a resold customer's billing details.
        'no_billing' => (bool) env( 'IXP_RESELLER_RESOLD_BILLING', false ),
    ],


    /* ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
    ;; Specifies whether to display and enable control of AS112 functionality for customers
    ;;
    ;; See https://docs.ixpmanager.org/latest/features/as112/
    ;; */
    'as112' => [
        'ui_active' => env( 'IXP_AS112_UI_ACTIVE', false ),
    ],


    /* ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
       ;; Peering Manager
       ;;
       ;; See: https://docs.ixpmanager.org/latest/features/peering-manager/
       ;;
       ;; The Peering Manager allows your members to send peering requests to other members
       ;; that contain all the necessary peering details.
       ;;
       ;; For testing / experimentation you can enabled test mode below and, when enabled, all
       ;; peering requests will be sent to the testemail.
       ;;
       ;; Normally, the peering manager adds a note to the peer's notes and sets a request last
       ;; sent date when a peering request is sent. In test mode, this will not happen.
       ;; If you want this to happen in test mode, set testnote and testdate to true below.
       ;;
       ;; */
    'peering_manager' => [
        'testmode'  => env( 'PEERING_MANAGER_TESTMODE', false ),
        'testemail' => env( 'PEERING_MANAGER_TESTEMAIL', "user@example.com" ),
        'testnote'  => env( 'PEERING_MANAGER_TESTNOTE', false ),
        'testdate'  => env( 'PEERING_MANAGER_TESTDATE', false ),
    ],


    'peering-matrix' => [

        // Minimum user auth level for the peering matrix
        // See https://docs.ixpmanager.org/latest/usage/users/#types-of-users
        'min-auth' => env( 'PEERING_MATRIX_MIN_AUTH', \IXP\Models\User::AUTH_PUBLIC ),

        // the number of days back we look is not a perfect science. generally, the bigger the interface / more
        // traffic, the less likely we'll find bgp sessions recently via sflow sampling.
        // 28 days seems good in practice but his can be changed in config/ixp.php
        'lookback_days' => env( 'PEERING_MATRIX_LOOKBACK_DAYS', 28 ),
    ],



    /* ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
       ;; Route Server and IRRDB Filtering
       ;;
       ;;
       ;; */

    'irrdb' => [

        // Which IRRDB query utility to use. Options are:
        // - none
        // - bgpq3
        // - bgpq4
        //
        // In release v7.2, we maintain the legacy default of bgpq3.
        'utility' => env( 'IXP_IRRDB_UTILITY', 'bgpq3' ),

        'bgpq3' => [
            // Filesystem path to bgpq3
            'path' => env( 'IXP_IRRDB_BGPQ3_PATH', 'bgpq3' ),
        ],

        'bgpq4' => [
            // Filesystem path to bgpq4
            'path' => env( 'IXP_IRRDB_BGPQ4_PATH', false ),
        ],

        // ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
        // Minimum subnet sizes
        //
        // Used by the route server/collector/as112 templates and
        // the bgpq3 command line.
        // Templates:
        //   - resources/views/api/v4/router/as112/bird/header.blade.php
        //   - resources/views/api/v4/router/collector/bird/header.blade.php
        //   - resources/views/api/v4/router/server/bird/header.blade.php
        //
        'min_v4_subnet_size' => env( 'IXP_IRRDB_MIN_V4_SUBNET_SIZE', 24 ),
        'min_v6_subnet_size' => env( 'IXP_IRRDB_MIN_V6_SUBNET_SIZE', 48 ),

    ],

    'default_maxprefixes' => [
        'v4' => env( 'IXP_DEFAULT_MAXPREFIXES_V4', 250 ),
        'v6' => env( 'IXP_DEFAULT_MAXPREFIXES_V6', 50 ),
    ],

    'exec' => [

        // printf style string:
        'ping4' => env( 'IXP_EXEC_PING4', "ping -4 -i 0.01 -w 2 -c 5 %s" ),
        'ping6' => env( 'IXP_EXEC_PING6', "ping -6 -i 0.01 -w 2 -c 5 %s" ),

        // arping is indexed on vlan.id so interfaces can be set appropriately
        // prepopulating some entries for ease but will need to find an alternate way
        // to handle this
        'arping' => [
            1  => env( 'IXP_EXEC_ARPING_1',  false ),
            2  => env( 'IXP_EXEC_ARPING_2',  false ),
            3  => env( 'IXP_EXEC_ARPING_3',  false ),
            4  => env( 'IXP_EXEC_ARPING_4',  false ),
            5  => env( 'IXP_EXEC_ARPING_5',  false ),
            6  => env( 'IXP_EXEC_ARPING_6',  false ),
            7  => env( 'IXP_EXEC_ARPING_7',  false ),
            8  => env( 'IXP_EXEC_ARPING_8',  false ),
            9  => env( 'IXP_EXEC_ARPING_9',  false ),
            10 => env( 'IXP_EXEC_ARPING_10', false ),
        ],
    ],


    'rpki' => [
        'rtr1' => [
            'host'        => env( 'IXP_RPKI_RTR1_HOST', false ),
            'port'        => env( 'IXP_RPKI_RTR1_PORT', '3323' ),
            'min_version' => env( 'IXP_RPKI_RTR1_MIN_VERSION', null ),
            'max_version' => env( 'IXP_RPKI_RTR1_MAX_VERSION', null ),
        ],
        'rtr2' => [
            'host'        => env( 'IXP_RPKI_RTR2_HOST', false ),
            'port'        => env( 'IXP_RPKI_RTR2_PORT', false ),
            'min_version' => env( 'IXP_RPKI_RTR2_MIN_VERSION', null ),
            'max_version' => env( 'IXP_RPKI_RTR2_MAX_VERSION', null ),
        ],
    ],


    // Filter known transit networks
    // Inspired by: http://bgpfilterguide.nlnog.net/guides/no_transit_leaks/
    // Overrides:
    'no_transit_asns' => [
        'override' => call_user_func( function() {
            $env = env( 'IXP_NO_TRANSIT_ASNS_OVERRIDE', false );

            if( $env === false ) {
                return false;
            }

            if( !$env ) {
                return [];
            }

            return explode( ',', $env );
        }),

        'exclude' => explode( ',', env( 'IXP_NO_TRANSIT_ASNS_EXCLUDE', '' ) ),
    ],


    //
    'snmp' => [

        // See https://docs.ixpmanager.org/latest/usage/switches/#snmp-and-port-types-iftype
        // Do not edit this file - set a .env variable of types to override the default.
        // The default is equivalent to:
        // IXP_SNMP_ALLOWED_INTERFACE_TYPES="6,135,136"
        'allowed_interface_types' => call_user_func( function() {
            $env = env( 'IXP_SNMP_ALLOWED_INTERFACE_TYPES', null );

            if( $env ) {
                return explode( ',', $env );
            }

            return [
                // \OSS_SNMP\MIBS\Iface::IF_TYPE_OTHER,              // 1 - e.g. Juniper irb.0
                \OSS_SNMP\MIBS\Iface::IF_TYPE_ETHERNETCSMACD,        // 6
                \OSS_SNMP\MIBS\Iface::IF_TYPE_L2VLAN,                // 135
                \OSS_SNMP\MIBS\Iface::IF_TYPE_L3IPVLAN,              // 136
                // \OSS_SNMP\MIBS\Iface::IF_TYPE_IEEE8023ADLAG,      // e.g. Juniper ae0.23
            ];
        }),
    ],


    // Content Security Policy: which scripts browsers may run on our pages.
    // See https://docs.ixpmanager.org/latest/install/security/#content-security-policy
    'content_security_policy' => [
        // enforce - browsers block anything else
        // report  - browsers only say what they would block, in their console
        // off     - no policy
        'mode' => env( 'IXP_CSP_MODE', 'enforce' ),

        // Other sites that scripts, styles and requests may come from or go to, such as for your own analytics, with
        // spaces between them: "https://stats.example.com https://cdn.example.com"
        'extra_sources' => (string)env( 'IXP_CSP_EXTRA_SOURCES', '' ),

        // Which sites can show our pages in a frame: 'none', 'self' (with the quotes), or addresses with spaces between them
        'frame_ancestors' => env( 'IXP_CSP_FRAME_ANCESTORS', "'self'" ),
    ],

];

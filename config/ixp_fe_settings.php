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
 *
 */


// Not a traditional Laravel config file - this is an IXP Manager config file which
// determines what .env elements are configurable via the frontend and sets up the
// form for this.

use IXP\Rules\IsCountry;
use IXP\Rules\NoIllegalChars;
use IXP\Rules\IpOrHostname;
use IXP\Rules\ValidPasswordMinLength;

return [

    /*
     * Configuration elements are arranged into panels
     */
    'panels' => [


        /*
         */
        'frontend_controllers' => [
            'title'       => 'Features',
            'description' => "These are features or modules that can be enabled or disabled. Some are
                                    disabled by default as they may require extra configuration settings. 
                                    Disabling a module will remove frontend elements such as menus and links also.",

            'fields' => [

                'as112'                     => [
                    'config_key' => 'ixp.as112.ui_active',
                    'dotenv_key' => 'IXP_AS112_UI_ACTIVE',
                    'type'       => 'radio',
                    'invert'     => false,
                    'rules'      => 'boolean',
                    'name'       => 'AS112 functionality',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/as112/',
                    'help'       => 'AS112 is a service which provides anycast reverse DNS lookup for several prefixes, 
                                        particularly RFC 1918 space. If you are providing an AS112 service to your members,
                                        this feature enables UI elements for that.',
                ],
                
                'app-passwords' => [
                    'config_key' => 'ixp_fe.frontend.disabled.app-passwords',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_APP_PASSWORD',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Application-Specific Passwords',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/app-passwords/', // can be null
                    'help'       => 'App Passwords can be used, where necessary, to bridge the gap to modern security
                                        standards where a necessary system creates a classic compliance headache, such
                                        as no direct support for Two-Factor Authentication (2FA). IXP Manager implements
                                        an application-specific password manager for the convenience of IXPs who need it
                                        and who do not have an alternative system.',
                ],
                
                'console-server-connection' => [
                    'config_key' => 'ixp_fe.frontend.disabled.console-server-connection',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_CONSOLE',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Console Server Connections',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/console-servers/', // can be null
                    'help'       => 'An IXP would typically have out-of-band access (for emergencies, firmware upgrades, 
                                        etc) to critical infrastructure devices by means of a console server. This 
                                        module allows you to record which equipment console server ports connect to.
                                        For larger exchanges, a modern DCIM system such as
                                        <a href="https://netboxlabs.com/dcim/" target="_blank">NetBox</a>
                                        is recommended.',
                ],

                'cust-kit'                  => [
                    'config_key' => 'ixp_fe.frontend.disabled.cust-kit',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_CUSTKIT',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Colocated Equipment',
                    'docs_url'   => null,
                    'help'       => 'If you provide equipment colocation services for members, the module will allow you to 
                                        maintain an inventory of this. For larger exchanges, a modern DCIM system such as
                                        <a href="https://netboxlabs.com/dcim/" target="_blank">NetBox</a> is recommended.',
                ],

                'logs'                      => [
                    'config_key' => 'ixp_fe.frontend.disabled.logs',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_LOGS',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Database Change Logging',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/dblogs/',
                    'help'       => 'Database change logging for changes made via the UI.',
                ],

                'docstore_customer'         => [
                    'config_key' => 'ixp_fe.frontend.disabled.docstore_customer',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_DOCSTORE_CUSTOMER',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Customer Document Store',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/docstore/',
                    'help'       => 'A per-member document store which allows administrators to upload documents on a 
                                        per-member basis. These can be made visible to administrators only or also to 
                                        users assigned to that specific member. Example use cases for this are member 
                                        application forms / contracts, completed / signed port upgrade forms, etc.',
                ],

                'docstore'                  => [
                    'config_key' => 'ixp_fe.frontend.disabled.docstore',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_DOCSTORE',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Document Store',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/docstore/',
                    'help'       => 'A general document store which allows administrators to make documents generally available 
                                        for specific user classes (public, customer user, customer admin, superadmin). Example 
                                        use cases for this are member upgrade forms, distribution of board or management minutes, etc.',
                ],

                'filtered-prefixes'         => [
                    'config_key' => 'ixp_fe.frontend.disabled.filtered-prefixes',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_FILTERED_PREFIXES',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Filtered Prefixes',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/route-servers/#displaying-filtered-prefixes',
                    'help'       => 'This feature provides members a live view of member prefixes filtered on the IXP\'s route servers.
                                        It requires that you are using IXP Manager\'s BIRD v2 route server configuration and
                                        have enabled the looking glass.'
                ],

                'lg'                        => [
                    'config_key' => 'ixp_fe.frontend.disabled.lg',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_LOOKING_GLASS',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Looking Glass',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/looking-glass/',
                    'help'       => 'IXP Manager supports full looking glass features when using the BIRD BGP daemon and 
                                        Bird\'s Eye (a simple, secure micro service for querying BIRD). This feature is a
                                        required element of some other features, such as the filtered prefixes.',
                ],

                'login_history' => [
                    'config_key' => 'ixp_fe.login_history.enabled',
                    'dotenv_key' => 'IXP_FE_LOGIN_HISTORY_ENABLED',
                    'type'       => 'radio',
                    'invert'     => false,
                    'rules'      => 'boolean',
                    'name'       => "Login History",
                    'help'       => 'Record user logins and view them in the UI. Expunged after six months by default.',
                ],


                'logo'                      => [
                    'config_key' => 'ixp_fe.frontend.disabled.logo',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_LOGO',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Member Logos',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/customers/#customer-logos',
                    'help'       => 'Allows customer users and administrators to upload and manage their organisation\'s logo.',
                ],

                'peering-manager'           => [
                    'config_key' => 'ixp_fe.frontend.disabled.peering-manager',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_PEERING_MANAGER',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Peering Manager',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peering-manager/',
                    'help'       => 'The Peering Manager is a fantastic tool that allows your members to view, compose, 
                                        request and track their peering requests with other IXP members.',
                ],

                'peering-matrix'            => [
                    'config_key' => 'ixp_fe.frontend.disabled.peering-matrix',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_PEERING_MATRIX',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Peering Matrix',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peering-matrix/',
                    'help'       => 'The peering matrix system builds up a list of who is peering with whom over your IXP. You 
                                        will need sFlow running with a 
                                        <a href="https://docs.ixpmanager.org/latest/features/peering-matrix/#data-source-sflow-bgp-session-detection" 
                                        target="_blank">BGP detector</a> running.',
                ],

                'vlaninterfaces-max-prefix-enabled' => [
                    'config_key' => 'ixp_fe.vlaninterfaces.max_prefix_enabled',
                    'dotenv_key' => 'IXP_FE_VLANINTERFACES_MAX_PREFIX_ENABLED',
                    'type'       => 'radio',
                    'invert'     => false,
                    'rules'      => 'boolean',
                    'name'       => 'Per-VLAN Interface Maximum Prefixes',
                    'docs_url'   => null,
                    'help'       => 'Allow maximum prefixes to be set per VLAN interface.
                                        If you only operate a single peering VLAN or infrastructure in one geographic location,
                                        you may want to disable this and only use the global maximum prefix settings for each
                                        member. Before disabling, run <code>php ./artisan customer:update-global-max-prefixes</code>',
                ],


                'phpinfo'                   => [
                    'config_key' => 'ixp_fe.frontend.disabled.phpinfo',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_PHPINFO',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'PHP Info',
                    'docs_url'   => null,
                    'help'       => 'The PHP Info option under IXP Utilities on the left-hand menu. This is available to 
                                        administrators only and shows the output of <code>phpinfo()</code>.',
                ],

                'rs-filters'                => [
                    'config_key' => 'ixp_fe.frontend.disabled.rs-filters',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_RS_FILTERS',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Route Server Filtering UI',
                    'docs_url'   => 'https://github.com/inex/IXP-Manager/releases/tag/v6.4.0',
                    'help'       => 'Community-based filtering is the standard way to allow route server participants at an IXP 
                        to control their routing policy. This feature allows IXP members to configure route server filtering in a web-based UI.',
                ],

                'settings'                => [
                    'config_key' => 'ixp_fe.frontend.disabled.settings',
                    'dotenv_key' => 'IXP_FE_FRONTEND_DISABLED_SETTINGS',
                    'type'       => 'radio',
                    'invert'     => true,
                    'rules'      => 'boolean',
                    'name'       => 'Settings UI Interface',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/settings',
                    'help'       => 'A UI for managing settings in the .env configuration file.',
                ],


            ],
        ],


        'identity' => [

            'title'       => 'IXP Identity',
            'description' => 'IXP Identity Information.',

            'fields' => [
                'orgname'          => [
                    'config_key' => 'identity.orgname',
                    'dotenv_key' => 'IDENTITY_ORGNAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Organisation Name',
                    'docs_url'   => null,
                    'help'       => 'What your IXP is generally known as. E.g. INEX, LONAP, etc.',
                ],
                'name'             => [
                    'config_key' => 'identity.name',
                    'dotenv_key' => 'IDENTITY_NAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Name',
                    'docs_url'   => null,
                    'help'       => 'What your IXP is generally known as. E.g. INEX, LONAP, etc.',
                ],
                'sitename'         => [
                    'config_key' => 'identity.sitename',
                    'dotenv_key' => 'IDENTITY_SITENAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Site Name',
                    'docs_url'   => null,
                    'help'       => 'The name of this website. E.g. INEX IXP Manager',
                ],
                'titlename'        => [
                    'config_key' => 'identity.titlename',
                    'dotenv_key' => 'IDENTITY_TITLENAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Site Title',
                    'docs_url'   => null,
                    'help'       => 'Your site/IXP name in the top left menu of IXP Manager.',
                ],
                'legalname'        => [
                    'config_key' => 'identity.legalname',
                    'dotenv_key' => 'IDENTITY_LEGALNAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Legal Name',
                    'docs_url'   => null,
                    'help'       => 'The full legal name of the IXP.',
                ],
                'location_city'    => [
                    'config_key' => 'identity.location.city',
                    'dotenv_key' => 'IDENTITY_CITY',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'City',
                    'docs_url'   => null,
                    'help'       => 'This is a fallback location, typically only used if it cannot be inferred from your facility settings.',
                ],
                'location_country' => [
                    'config_key' => 'identity.location.country',
                    'dotenv_key' => 'IDENTITY_COUNTRY',
                    'type'       => 'select',
                    'options'    => [ 'type' => 'countries' ], // special option list for countries
                    'rules'      => ['nullable', 'string', 'size:2', new IsCountry()],
                    'name'       => 'Country',
                    'docs_url'   => null,
                    'help'       => 'This is a fallback location, typically only used if it cannot be inferred from your facility settings.',
                ],
                'email'            => [
                    'config_key' => 'identity.email',
                    'dotenv_key' => 'IDENTITY_EMAIL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
                    'name'       => 'Email Address',
                    'docs_url'   => null,
                    'help'       => 'Typically your support or other generic contact email address.',
                ],


                'corporate_url'    => [
                    'config_key' => 'identity.corporate_url',
                    'dotenv_key' => 'IDENTITY_CORPORATE_URL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'url', 'max:255', new NoIllegalChars],
                    'name'       => 'Corporate URL',
                    'docs_url'   => null,
                    'help'       => 'E.g. https://www.example.com/',
                ],
                'url'              => [
                    'config_key' => 'identity.url',
                    'dotenv_key' => 'APP_URL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'url', 'max:255', new NoIllegalChars],
                    'name'       => 'IXP Manager URL',
                    'docs_url'   => null,
                    'help'       => 'E.g. https://www.example.com/portal/',
                ],

                'alerts_recipient_name' => [
                    'config_key' => 'mail.alerts_recipient.name',
                    'dotenv_key' => 'IDENTITY_ALERTS_NAME',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'Alert Recipient Name',
                    'docs_url'   => null,
                    'help'       => 'IXP Manager will need to send alert emails. This is the recipient\'s name for these alerts. 
                                        E.g. MyIXP Ops Team',
                ],

                'alerts_recipient_address' => [
                    'config_key' => 'mail.alerts_recipient.address',
                    'dotenv_key' => 'IDENTITY_ALERTS_EMAIL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
                    'name'       => 'Alert Recipient Email Address',
                    'docs_url'   => null,
                    'help'       => 'IXP Manager will need to send alert emails. This is the recipient\'s email for these alerts. 
                                        E.g. ops@example.com',
                ],

//                'testemail'        => [
//                    'config_key' => 'identity.testemail',
//                    'dotenv_key' => 'IDENTITY_TESTEMAIL',
//                    'type'       => 'text',
//                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
//                    'name'       => 'Test Email Address',
//                    'docs_url'   => null,
//                    'help'       => 'Used by the peering manager for testing when `ixp.peering_manager.testemail` is set to true.',
//                ],
                'watermark'        => [
                    'config_key' => 'identity.watermark',
                    'dotenv_key' => 'IDENTITY_WATERMARK',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:100', new NoIllegalChars],
                    'name'       => 'Watermark',
                    'docs_url'   => null,
                    'help'       => 'Printed on some graphs, etc. E.g., "INEX, Ireland"',
                ],
                'support_email'    => [
                    'config_key' => 'identity.support_email',
                    'dotenv_key' => 'IDENTITY_SUPPORT_EMAIL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
                    'name'       => 'Support Email Address',
                    'docs_url'   => null,
                    'help'       => 'Your support/operations email address.',
                ],
                'support_phone'    => [
                    'config_key' => 'identity.support_phone',
                    'dotenv_key' => 'IDENTITY_SUPPORT_PHONE',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:100', new NoIllegalChars],
                    'name'       => 'Support Phone Number',
                    'docs_url'   => null,
                    'help'       => 'Your support/operations phone number.',
                ],
                'support_hours'    => [
                    'config_key' => 'identity.support_hours',
                    'dotenv_key' => 'IDENTITY_SUPPORT_HOURS',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:100', new NoIllegalChars],
                    'name'       => 'Support Hours',
                    'docs_url'   => null,
                    'help'       => 'Hours that support is normally available. Standard industry nomenclature includes: 24/7, 8x5, 8x7, 12x5, 12x7',
                ],
                'billing_email'    => [
                    'config_key' => 'identity.billing_email',
                    'dotenv_key' => 'IDENTITY_BILLING_EMAIL',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
                    'name'       => 'Billing Email Address',
                    'docs_url'   => null,
                    'help'       => 'Your billing/accounting contact email address.',
                ],
                'billing_phone'    => [
                    'config_key' => 'identity.billing_phone',
                    'dotenv_key' => 'IDENTITY_BILLING_PHONE',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:100', new NoIllegalChars],
                    'name'       => 'Billing Phone Number',
                    'docs_url'   => null,
                    'help'       => 'Your billing/accounting contact phone number.',
                ],
                'billing_hours'    => [
                    'config_key' => 'identity.billing_hours',
                    'dotenv_key' => 'IDENTITY_BILLING_HOURS',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:100', new NoIllegalChars],
                    'name'       => 'Billing Hours',
                    'docs_url'   => null,
                    'help'       => 'Hours that billing support is normally available. Standard industry nomenclature includes: 24/7, 8x5, 8x7, 12x5, 12x7',
                ],

                'biglogo'          => [
                    'config_key' => 'identity.biglogo',
                    'dotenv_key' => 'IDENTITY_BIGLOGO',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:500', new NoIllegalChars],
                    'name'       => 'Big Logo',
                    'docs_url'   => null,
                    'help'       => 'URL of the logo to use on the login page. Can be <code>https://...</code> or <code>file:///home/...</code>',
                ],
            ],

        ],

        'auth' => [

            'title'       => 'Authentication',
            'description' => "Authentication-related options.",

            'fields' => [

                '2fa_enabled'                => [
                    'config_key' => 'google2fa.enabled',
                    'dotenv_key' => 'TWO_FACTOR_ENABLED',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'Two-factor Authentication (2fa) Enabled',
                    'docs_url'   => 'https://docs.ixpmanager.org/usage/authentication/#two-factor-authentication-2fa',
                    'help'       => 'If you disable this, 2fa will not be an option for securing user logins, and any users with existing 2fa will not be required to confirm it on login.',
                ],

                'ixpm_2fa_enforce_for_users' => [

                    'config_key' => 'google2fa.ixpm_2fa_enforce_for_users',
                    'dotenv_key' => 'TWO_FACTOR_ENFORCE_FOR_USERS',
                    'type'       => 'select',
                    'options'    => [ 'type' => 'array', 'list' => \IXP\Models\User::$PRIVILEGES_TEXT + [ 4 => 'Do not enforce for any user' ] ],
                    'name'       => "Enforce 2FA for Users >=",
                    'rules'      => 'required_if_accepted:2fa_enabled|integer|in:1,2,3,4',
                    'docs_url'   => 'https://docs.ixpmanager.org/usage/authentication/#enforcing-2fa-for-users',
                    'help'       => 'Choose between allowing users to opt into 2fa, or requiring all users with minimum selected privilege.',
                ],

                'secure_session_cookie' => [
                    'config_key' => 'session.secure',
                    'dotenv_key' => 'SESSION_SECURE_COOKIE',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'Enforce secure session cookies',
                    'help'       => 'By setting this option, session cookies will only be sent back to the server if the browser has a HTTPS connection. '
                                    . 'This will keep the cookie from being sent to you if it can not be done securely. Note that all cookies are also encrypted.',
                ],

                'peeringdb_oauth_enabled'                => [
                    'config_key' => 'auth.peeringdb.enabled',
                    'dotenv_key' => 'AUTH_PEERINGDB_ENABLED',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'PeeringDB OAuth Enabled',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peeringdb-oauth/',
                    'help'       => 'Enable OAuth with PeeringDB. Note several additional settings below are required.',
                ],

                'peeringdb_oauth_client_id'          => [
                    'config_key' => 'services.peeringdb.client_id',
                    'dotenv_key' => 'PEERINGDB_OAUTH_CLIENT_ID',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'required_if_accepted:peeringdb_oauth_enabled', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'PeeringDB OAuth Client ID',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peeringdb-oauth/',
                    'help'       => 'PeeringDB OAuth client ID - you will receive this from PeeringDB',
                ],

                'peeringdb_oauth_client_secret'          => [
                    'config_key' => 'services.peeringdb.client_secret',
                    'dotenv_key' => 'PEERINGDB_OAUTH_CLIENT_SECRET',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'required_if_accepted:peeringdb_oauth_enabled', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'PeeringDB OAuth Client Secret',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peeringdb-oauth/',
                    'help'       => 'PeeringDB OAuth client secret - you will receive this from PeeringDB',
                ],

                'peeringdb_oauth_redirect'          => [
                    'config_key' => 'services.peeringdb.redirect',
                    'dotenv_key' => 'PEERINGDB_OAUTH_REDIRECT',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'required_if_accepted:peeringdb_oauth_enabled', 'url', 'max:255', new NoIllegalChars],
                    'name'       => 'PeeringDB OAuth Redirect',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/peeringdb-oauth/',
                    'help'       => 'PeeringDB OAuth - post authentication redirect target on IXP Manager. Assuming your '
                                        . 'APP_URL is correct, then: <code>' . config('app.url') . '/auth/login/peeringdb/callback</code>'
                ],

                'password_policy_minimum_length' => [
                    'config_key' => 'password_policy.minimum_length',
                    'dotenv_key' => 'PASSWORD_POLICY_MINIMUM_LENGTH',
                    'type'       => 'integer',
                    'name'       => 'Password Policy: Minimum password length?',
                    'rules'      => ['nullable', 'integer', new ValidPasswordMinLength(), 'max:72', new NoIllegalChars],
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/authentication#password-policy',
                    'help'       => 'The minimum password length. When 2FA is enabled for all users, the lower limit is 8 characters. When disabled or only forced for some users the lower limit is 15 characters. The setting cannot be higher than 72 as IXP Manager uses the bcrypt hashing algorithm.',
                ],

                'password_policy_not_compromised' => [
                    'config_key' => 'password_policy.not_compromised',
                    'dotenv_key' => 'PASSWORD_POLICY_REQUIRE_NOT_COMPROMISED',
                    'type'       => 'radio',
                    'name'       => 'Password Policy: Compromised password check?',
                    'rules'      => 'boolean',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/authentication#password-policy',
                    'help'       => "Reject passwords which are known to be compromised. Passwords will be checked against the Have I Been Pwned database. The full password is not sent to a third party, but rather, the first 5 characters of it's SHA-1 hash is used to query for compromised passwords with the same prefix, and the rest of the check is performed on the IXP Manager webserver.",
                ],

                'password_policy_require_mixed_case' => [
                    'config_key' => 'password_policy.require_mixed_case',
                    'dotenv_key' => 'PASSWORD_POLICY_REQUIRE_MIXED_CASE',
                    'type'       => 'radio',
                    'name'       => 'Password Policy: Require mixed case?',
                    'rules'      => 'boolean',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/authentication#password-policy',
                    'help'       => 'Choose whether passwords must contain at least one uppercase and lowercase letter. Note: Composition requirements conflict with <a href="https://pages.nist.gov/800-63-4/sp800-63b.html" target="_blank">NIST guidelines</a>.',
                ],

                'password_policy_require_numbers' => [
                    'config_key' => 'password_policy.require_numbers',
                    'dotenv_key' => 'PASSWORD_POLICY_REQUIRE_NUMBERS',
                    'type'       => 'radio',
                    'name'       => 'Password Policy: Require numbers?',
                    'rules'      => 'boolean',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/authentication#password-policy',
                    'help'       => 'Choose whether passwords must contain at least one number. Note: Composition requirements conflict with <a href="https://pages.nist.gov/800-63-4/sp800-63b.html" target="_blank">NIST guidelines</a>.',
                ],

                'password_policy_require_symbols' => [
                    'config_key' => 'password_policy.require_symbols',
                    'dotenv_key' => 'PASSWORD_POLICY_REQUIRE_SYMBOLS',
                    'type'       => 'radio',
                    'name'       => 'Password Policy: Require symbols?',
                    'rules'      => 'boolean',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/authentication#password-policy',
                    'help'       => 'Choose whether passwords must contain at least one symbol. Note: Composition requirements conflict with <a href="https://pages.nist.gov/800-63-4/sp800-63b.html" target="_blank">NIST guidelines</a>.',
                ],

                'ripe_api_key'          => [
                    'config_key' => 'ixp_api.rir.ripe_api_key',
                    'dotenv_key' => 'IXP_RIPE_API_KEY',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'RIPE API Key for Updating RIR Objects',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/rir-objects/',
                    'help'       => 'RIPE REST API key - you will receive this from your RIPE LIR portal account',
                ],
                
                'unsecured_api_access'                => [
                    'config_key' => 'ixp_api.unsecured_api_access',
                    'dotenv_key' => 'UNSECURED_API_ACCESS',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'Unsecured API Access Enabled',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/install/security/',
                    'help'       => 'IXP Manager v7.1.0 introduced an admin/ prepend on APIs for securing them. For v7.1.0 only, unsecured access will be enabled by default to allow administrators migrate their API clients.',
                ],

                'api_key_via_get'      => [
                    'config_key' => 'ixp_api.allow_apikeys_get_parameter',
                    'dotenv_key' => 'IXP_ALLOW_DEPRECATED_APIKEYS_VIA_GET',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'Allow API authentication via GET parameter',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/install/security/',
                    'help'       => 'This setting determines whether IXP Manager will accept API keys provided via GET parameter. It is on by default in v7.3.0, but will be disabled by default in v7.4.0.',
                ],
            
            ],

        ],

        'third_party' => [

            'title'       => '3rd Parties',
            'description' => "Configuration options for third-party services.",

            'fields' => [

                'peeringdb_api_key' => [

                    'config_key' => 'ixp_api.peeringDB.api-key',
                    'dotenv_key' => 'IXP_API_PEERING_DB_API_KEY',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => "PeeringDB API Key",
                    'docs_url'   => 'https://docs.peeringdb.com/howto/api_keys/',
                    'help'       => "IXP Manager uses information from PeeringDB in several places. Setting an API
                                        key is highly recommended so that additional information can be accessed, and to
                                        prevent rate limiting.",
                ],

            ],
        ],

        'ixf_export' => [

            'title'       => 'IX-F Export',
            'description' => "Configuration options for the IX-F export.",

            'fields' => [

                'ixf_public'           => [
                    'config_key' => 'ixp_api.json_export_schema.public',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_PUBLIC',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'IX-F Export is Public',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/ixf-export/',
                    'help'       => 'We strongly advise you <b>not</b> to disable public access if you are a standard IXP. Remember, the '
                                        . 'public version is essentially the same list as you would provide on your standard website\'s list of members. '
                                        . 'If you disable this, then only logged-in users can access the IX-F export.',
                ],

                'ixf_access_key'       => [
                    'config_key' => 'ixp_api.json_export_schema.access_key',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_ACCESS_KEY',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars],
                    'name'       => 'IX-F Export Access Key',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#configuration-options',
                    'help'       => 'If you disable public access, then you can set an access key (password) here to allow remote non-logged in access.',
                ],

                'ixf_excludes_rfc5398' => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.rfc5398',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_RFC5398',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'IX-F Export - Exclude RFC 5398 ASNs',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-members',
                    'help'       => 'Excludes members with documentation ASNs (64496 - 64511, 65536 - 65551)',
                ],

                'ixf_excludes_rfc6996' => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.rfc6996',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_RFC6996',
                    'type'       => 'radio',
                    'rules'      => 'boolean',
                    'name'       => 'IX-F Export - Exclude RFC 6996 ASNs',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-members',
                    'help'       => 'Excludes members with private ASNs (64512 - 65534, 4200000000 - 4294967294)',
                ],

                'ixf_excludes_tags'    => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.tags',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_TAGS',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Excludes Tags',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-members',
                    'help'       => 'You can exclude members by tag by setting this option. E.g. <code>tag1|tag2</code>',
                ],

                'ixf_excludes_asnum'    => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.asnum',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_ASNUM',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Excludes ASNs',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-members',
                    'help'       => 'You can exclude members by ASN by setting this option. E.g. <code>64496|64497|...</code>',
                ],

                'ixf_excludes_switch'  => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.switch',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_SWITCH',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Exclude Switch Info',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-some-data',
                    'help'       => 'If you need, e.g., to exclude the model and software version from switch information, you can set the following: <code>model|software</code>',
                ],

                'ixf_excludes_ixp'  => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.ixp',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_IXP',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Exclude IXP Info',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-some-data',
                    'help'       => 'If you need, e.g., to exclude some of your IXP information, you can set the following: <code>name|url</code>',
                ],

                'ixf_excludes_member'  => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.member',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_MEMBER',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Exclude Member Info',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-some-data',
                    'help'       => 'If you need, e.g., to exclude some member information, you can set the following: <code>peering_policy|member_type</code>',
                ],

                'ixf_excludes_intinfo'  => [
                    'config_key' => 'ixp_api.json_export_schema.excludes.intinfo',
                    'dotenv_key' => 'IXP_API_JSONEXPORTSCHEMA_EXCLUDE_INTINFO',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'IX-F Export - Exclude Interface Info',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/ixf-export/#excluding-some-data',
                    'help'       => 'If you need, e.g., to exclude some of your members\' interface information, you can set the following: <code>mac_addresses|routeserver</code>',
                ],

            ],

        ],

        'admin_options' => [

            'title'       => 'Admin',
            'description' => "Various administrator-related options.",

            'fields' => [

                'default_graph_period' => [

                    'config_key' => 'ixp_fe.admin_dashboard.default_graph_period',
                    'dotenv_key' => 'IXP_FE_ADMIN_DASHBOARD_DEFAULT_GRAPH_PERIOD',
                    'type'       => 'select',
                    'options'    => [ 'type' => 'array', 'list' => array_filter( IXP\Services\Grapher\Graph::PERIODS, function( $k ) {
                            return $k !== IXP\Services\Grapher\Graph::PERIOD_CUSTOM;
                        }, ARRAY_FILTER_USE_KEY  ) ],
                    'rules'      => "nullable|string|in:" . implode( ',', array_keys( IXP\Services\Grapher\Graph::PERIODS ) ),
                    'name'       => "Default Graph Period",
                    'help'       => 'Default graph period on the admin dashboard.',
                ],

                'channelgroup_start' => [
                    'config_key' => 'ixp_fe.interfaces.channelgroup_start',
                    'dotenv_key' => 'IXP_FE_CHANNELGROUP_START',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'min:0', new NoIllegalChars],
                    'name'       => 'Channel Group Start',
                    'help'       => 'First channel group number considered for automatic LAG assignment.
                                        Set to 0 to begin from the lowest number already in use for the switch and assign the next available number.',
                ],

                'channelgroup_end' => [
                    'config_key' => 'ixp_fe.interfaces.channelgroup_end',
                    'dotenv_key' => 'IXP_FE_CHANNELGROUP_END',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'min:1', 'gt:channelgroup_start', new NoIllegalChars],
                    'name'       => 'Channel Group End',
                    'help'       => 'End range for automatic LAG assignment. For example, 1000 allows assignments up to 999.',
                ],


                'billing-updates-notification' => [

                    'config_key' => 'ixp_fe.customer.billing_updates_notify',
                    'dotenv_key' => 'IXP_FE_CUSTOMER_BILLING_UPDATES_NOTIFY',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'email', 'max:255', new NoIllegalChars],
                    'name'       => 'Billing Updates Notification',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/customers/#notification-of-billing-details-changed',
                    'help'       => "If a member edits their billing details in their portal, the changes can be emailed to 
                                        this address. If left blank, then no emails will be sent.",
                ],

                // do we need more Grapher attributes here?
            ],
        ],

        'route_servers' => [

            'title'       => 'Route Servers',
            'description' => "Options for route servers. <b>Changing any of these will affect production route servers! Proceed with caution.</b> ",

            'fields' => [

                'rs_min_v4_subnet_size' => [
                    'config_key' => 'ixp.irrdb.min_v4_subnet_size',
                    'dotenv_key' => 'IXP_IRRDB_MIN_V4_SUBNET_SIZE',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'between:1,32', new NoIllegalChars],
                    'name'       => 'Minimum IPv4 Subnet Size',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/route-servers/',
                    'help'       => 'Minimum IPv4 subnet size accepted by route servers. Should be no more specific than a /24.',
                ],

                'rs_min_v6_subnet_size' => [
                    'config_key' => 'ixp.irrdb.min_v6_subnet_size',
                    'dotenv_key' => 'IXP_IRRDB_MIN_V6_SUBNET_SIZE',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'between:1,128', new NoIllegalChars],
                    'name'       => 'Minimum IPv6 Subnet Size',
                    'docs_url'   => 'https://docs.ixpmanager.org/7.0/features/route-servers/',
                    'help'       => 'Minimum IPv6 subnet size accepted by route servers. Should be no more specific than a /48.',
                ],

                'rs_default_maxprefixes_v4' => [
                    'config_key' => 'ixp.default_maxprefixes.v4',
                    'dotenv_key' => 'IXP_DEFAULT_MAXPREFIXES_V4',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'min:1', new NoIllegalChars],
                    'name'       => 'Default IPv4 Max Prefixes',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/customers/#peering-details',
                    'help'       => 'Default IPv4 maximum prefix limit for router BGP sessions. IXP Manager uses this value
                                        if the VLAN interface and the member do not have a maximum prefix limit.',
                ],

                'rs_default_maxprefixes_v6' => [
                    'config_key' => 'ixp.default_maxprefixes.v6',
                    'dotenv_key' => 'IXP_DEFAULT_MAXPREFIXES_V6',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'min:1', new NoIllegalChars],
                    'name'       => 'Default IPv6 Max Prefixes',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/usage/customers/#peering-details',
                    'help'       => 'Default IPv6 maximum prefix limit for router BGP sessions. IXP Manager uses this value
                                        if the VLAN interface and the member do not have a maximum prefix limit.',
                ],

                'rs-filters-ttl' => [
                    // this via config() will give default value
                    'config_key' => 'ixp_fe.rs-filters.ttl',
                    'dotenv_key' => 'IXP_FE_RS_FILTERS_TIME_TO_LIVE',
                    'type'       => 'textarea',
                    'rules'      => ['nullable', 'string', 'max:1024', new NoIllegalChars],
                    'name'       => 'Route Server Update Period',
                    //'docs_url'   => '',
                    'help'       => "If you have enabled the route server community filtering via the UI option, then your members will
                                        need to know how often you update their configurations. The text you enter here will be 
                                        displayed on the route server filters page.",
                ],

                'rs_rpki_rtr1_host' => [
                    'config_key' => 'ixp.rpki.rtr1.host',
                    'dotenv_key' => 'IXP_RPKI_RTR1_HOST',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new IpOrHostname, new NoIllegalChars],
                    'name'       => 'RPKI Validator #1 Host',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/rpki/',
                    'help'       => 'IP address of the first RPKI local cache / validator. This will be inserted into the generated route server configuration if RPKI is enabled.',
                ],

                'rs_rpki_rtr1_port' => [
                    'config_key' => 'ixp.rpki.rtr1.port',
                    'dotenv_key' => 'IXP_RPKI_RTR1_PORT',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'between:1,65535', new NoIllegalChars],
                    'name'       => 'RPKI Validator #1 Port',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/rpki/',
                    'help'       => 'Port to connect to on the first RPKI local cache / validator. This will be inserted into the generated route server configuration if RPKI is enabled.',
                ],

                'rs_rpki_rtr2_host' => [
                    'config_key' => 'ixp.rpki.rtr2.host',
                    'dotenv_key' => 'IXP_RPKI_RTR2_HOST',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new IpOrHostname, new NoIllegalChars],
                    'name'       => 'RPKI Validator #2 Host',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/rpki/',
                    'help'       => 'IP address of the second RPKI local cache / validator. This will be inserted into the generated route server configuration if RPKI is enabled.',
                ],

                'rs_rpki_rtr2_port' => [
                    'config_key' => 'ixp.rpki.rtr2.port',
                    'dotenv_key' => 'IXP_RPKI_RTR2_PORT',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'integer', 'between:1,65535', new NoIllegalChars],
                    'name'       => 'RPKI Validator #2 Port',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/rpki/',
                    'help'       => 'Port to connect to on the second RPKI local cache / validator. This will be inserted into the generated route server configuration if RPKI is enabled.',
                ],

            ],
        ],


        'utilities' => [

            'title'       => 'System Utilities',
            'description' => "Paths and options for system utilities.",

            'fields' => [

                'irrdb_utility' => [
                    'config_key' => 'ixp.irrdb.utility',
                    'dotenv_key' => 'IXP_IRRDB_UTILITY',
                    'type'       => 'select',
                    'options'    => [
                        'type' => 'array',
                        'list' => [ 'bgpq3' => 'bgpq3', 'bgpq4' => 'bgpq4' ],
                    ],
                    'rules'      => 'string|in:bgpq3,bgpq4',
                    'name'       => 'IRRDB utility',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/irrdb/',
                    'help'       => 'Software to use for IRRDB lookups. This defaults to bgpq3.',
                ],

                'bgpq3_path' => [
                    'config_key' => 'ixp.irrdb.bgpq3.path',
                    'dotenv_key' => 'IXP_IRRDB_BGPQ3_PATH',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars, 'regex:/^(?:\/(?:[a-zA-Z0-9._-]+\/)*)?[a-zA-Z0-9._-]+$/',
//                        Rule::when(function () {
//                            return request()->input('irrdb_utility') === 'bgpq3';
//                        }, new ExistsAndExecutable)
                    ],
                    'name'       => 'Path to bgpq3 utility',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/irrdb/',
                    'help'       => 'Full path to the bgpq3 executable, or an executable in $PATH.',
                ],

                'bgpq4_path' => [
                    'config_key' => 'ixp.irrdb.bgpq4.path',
                    'dotenv_key' => 'IXP_IRRDB_BGPQ4_PATH',
                    'type'       => 'text',
                    'rules'      => ['nullable', 'string', 'max:255', new NoIllegalChars, 'regex:/^(?:\/(?:[a-zA-Z0-9._-]+\/)*)?[a-zA-Z0-9._-]+$/',
//                        Rule::when(function () {
//                            return request()->input('irrdb_utility') === 'bgpq4';
//                        }, new ExistsAndExecutable)
                    ],
                    'name'       => 'Path to bgpq4 utility',
                    'docs_url'   => 'https://docs.ixpmanager.org/latest/features/irrdb/',
                    'help'       => 'Full path to the bgpq4 executable, or an executable in $PATH.',
                ],

            ],

        ],

    ],


];

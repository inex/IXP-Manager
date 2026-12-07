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
 * FITNESS FOR A PARTICULAR PURPOSE.  See the GpNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License v2.0
 * along with IXP Manager.  If not, see:
 *
 * http://www.gnu.org/licenses/gpl-2.0.html
 */

use IXP\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard'     => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session", "token"
    |
    */

    'guards' => [
        'web' => [
            'driver'    => 'session',
            'provider'  => 'users',
            'expire'    => (int) env( 'AUTH_TOKEN_EXPIRE', 43200 ), // optional token expiration time, in minutes (30 days is the default)
        ],

        'api' => [
            'driver'    => 'token',
            'provider'  => 'users',
            'hash'      => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */
    'providers' => [
        'users' => [
            'driver'    => 'eloquent',
            'model'     => User::class,
        ],

//         'users' => [
//             'driver' => 'database',
//             'table' => 'user',
//         ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider'  => 'users',
            'email'     => 'auth.emails.password',
            'table'     => 'password_resets',
            'expire'    => 10080, // 7 days
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

//    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    /*
    |--------------------------------------------------------------------------
    | OAuth via PeeringDB
    |--------------------------------------------------------------------------
    |
    */
    'peeringdb' => [
        'enabled'   => env( 'AUTH_PEERINGDB_ENABLED', false ),
        'privs'     => env( 'AUTH_PEERINGDB_PRIVS',   User::AUTH_CUSTUSER ),
    ],

    /**
     * Make a failed login attempt take this long to respond. Should be sufficient to swallowed up timing differences.
     * (Failed login currently takes approx ~400ms on local machine or lightly less)
     */
    'failed_login_min_duration' => 1_200_000,

    'lockout' => [
        /**
         * The number of failed password attempts before the user account is throttled.
         * Defaults to 5 attempts.
         */
        'password_attempts'   => max(1, (int) env('AUTH_LOCKOUT_PASSWORD_ATTEMPTS', 5) ),

        /**
         * The longest duration allowed between login attempts when logins are throttled.
         * Defaults to 15 minutes. Unit: minutes.
         */
        'max_login_throttle'  => max(1, (int) env('AUTH_LOCKOUT_MAX_LOGIN_THROTTLE', 15) ),

        /**
         * Minutes after which failed password attempts no longer count. A failure after this long
         * starts the count again from one. Values below max_login_throttle are raised to it.
         *
         * This is the main control over account getting a clean slate, and when `unknown_user_login_attempts`
         * rows can be pruned.
         * Defaults to 24 hours. Unit: minutes.
         */
        'password_attempts_expiry' => max(1, (int) env('AUTH_LOCKOUT_PASSWORD_ATTEMPTS_EXPIRY', 1440) ),

        /**
         * The maximum number of login attempts before the user account is locked. Defaults to 5 attempts.
         */
        'two_factor_attempts' => max(1, (int) env('AUTH_LOCKOUT_2FA_ATTEMPTS', 5) ),
    ]
];
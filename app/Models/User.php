<?php

namespace IXP\Models;

/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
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

use Eloquent;

use Illuminate\Database\Eloquent\{
    Builder,
    Model,
    Relations\BelongsTo,
    Relations\BelongsToMany,
    Relations\HasMany,
    Relations\HasOne};

use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;

use Illuminate\Contracts\Auth\{
    CanResetPassword as CanResetPasswordContract,
    Authenticatable as AuthenticatableContract
};

use Illuminate\Contracts\Translation\HasLocalePreference;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use IXP\Events\Auth\ForgotPassword as ForgotPasswordEvent;

use IXP\Services\Auth\Google2FAAuthenticator;

use IXP\Traits\Observable;

/**
 * IXP\Models\User
 *
 * @property int $id
 * @property int|null $custid
 * @property string|null $username
 * @property string|null $password
 * @property string|null $email
 * @property string|null $authorisedMobile
 * @property int|null $uid
 * @property int|null $disabled
 * @property int|null $lastupdatedby
 * @property string|null $creator
 * @property string|null $name
 * @property int|null $peeringdb_id
 * @property array<array-key, mixed>|null $extra_attributes (DC2Type:json)
 * @property array<array-key, mixed>|null $prefs
 * @property int $password_fail_count
 * @property Carbon|null $no_login_until
 * @property Carbon|null $password_last_fail_at
 * @property Carbon|null $logins_throttled_notified_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\ApiKey> $apiKeys
 * @property-read int|null $api_keys_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\AppPassword> $appPasswords
 * @property-read int|null $app_passwords_count
 * @property-read \IXP\Models\CustomerToUser|null $currentCustomerToUser
 * @property-read \IXP\Models\Customer|null $customer
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\CustomerToUser> $customerToUser
 * @property-read int|null $customer_to_user_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\Customer> $customers
 * @property-read int|null $customers_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \IXP\Models\User2FA|null $user2FA
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\UserRememberToken> $userRememberTokens
 * @property-read int|null $user_remember_tokens_count
 * @method static Builder<static>|User activeOnly()
 * @method static Builder<static>|User byPrivs(?int $priv = null)
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User whereAuthorisedMobile($value)
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereCreator($value)
 * @method static Builder<static>|User whereCustid($value)
 * @method static Builder<static>|User whereDisabled($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereExtraAttributes($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereLastupdatedby($value)
 * @method static Builder<static>|User whereLoginsThrottledNotifiedAt($value)
 * @method static Builder<static>|User whereName($value)
 * @method static Builder<static>|User whereNoLoginUntil($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User wherePasswordFailCount($value)
 * @method static Builder<static>|User wherePasswordLastFailAt($value)
 * @method static Builder<static>|User wherePeeringdbId($value)
 * @method static Builder<static>|User wherePrefs($value)
 * @method static Builder<static>|User whereUid($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 * @method static Builder<static>|User whereUsername($value)
 * @mixin Eloquent
 */
class User extends Model implements AuthenticatableContract, CanResetPasswordContract, HasLocalePreference
{
    use Authenticatable, Authorizable, CanResetPassword, Notifiable, Observable;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user';

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'extra_attributes'  => 'json',
        'prefs'             => 'json',
        'no_login_until'    => 'datetime',
        'password_last_fail_at'        => 'datetime',
        'logins_throttled_notified_at' => 'datetime',
    ];

    protected $attributes = [
        'extra_attributes'  => '[]',
        'prefs'             => '{}',
    ];

    public const int AUTH_PUBLIC    = 0;
    public const int AUTH_CUSTUSER  = 1;
    public const int AUTH_CUSTADMIN = 2;
    public const int AUTH_SUPERUSER = 3;

    /**
     * @var array<int, string>
     */
    public static array $PRIVILEGES = [
        self::AUTH_CUSTUSER  => 'CUSTUSER',
        self::AUTH_CUSTADMIN => 'CUSTADMIN',
        self::AUTH_SUPERUSER => 'SUPERUSER',
    ];

    public static array $PRIVILEGES_ALL = [
        self::AUTH_PUBLIC    => 'PUBLIC',
        self::AUTH_CUSTUSER  => 'CUSTUSER',
        self::AUTH_CUSTADMIN => 'CUSTADMIN',
        self::AUTH_SUPERUSER => 'SUPERUSER',
    ];

    public static array $PRIVILEGES_TEXT = [
        self::AUTH_CUSTUSER  => 'Customer User',
        self::AUTH_CUSTADMIN => 'Customer Administrator',
        self::AUTH_SUPERUSER => 'Superuser',
    ];

    public static array $PRIVILEGES_TEXT_ALL = [
        self::AUTH_PUBLIC    => 'Public / Non-User',
        self::AUTH_CUSTUSER  => 'Customer User',
        self::AUTH_CUSTADMIN => 'Customer Administrator',
        self::AUTH_SUPERUSER => 'Superuser',
    ];

    public static array $PRIVILEGES_TEXT_NONSUPERUSER = [
        self::AUTH_CUSTUSER  => 'Customer User',
        self::AUTH_CUSTADMIN => 'Customer Administrator',
    ];

    public static array $PRIVILEGES_TEXT_VSHORT = [
        self::AUTH_CUSTUSER  => 'CU',
        self::AUTH_CUSTADMIN => 'CA',
        self::AUTH_SUPERUSER => 'SU',
    ];

    /**
     * This ensures that when changes affecting custid are saved, that we purge 'currentCustomerToUser' relation from memory
     * Otherwise we are keeping around the old record referring to a different customer to user record.
     */
    #[\Override]
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged('custid')) {
                $user->unsetRelation('currentCustomerToUser');
            }
        });
    }

    /**
     * Get the remember tokens for the user
     *
     * @return HasMany<UserRememberToken, User>
     */
    public function userRememberTokens(): HasMany
    {
        return $this->hasMany(UserRememberToken::class, 'user_id' );
    }

    /**
     * Get the remember tokens for the user
     *
     * @return HasOne<User2FA, User>
     */
    public function user2FA(): HasOne
    {
        return $this->hasOne(User2FA::class, 'user_id' );
    }

    /**
     * Get the customer
     *
     * @return BelongsTo<Customer, User>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'custid');
    }

    /**
     * Get the api keys for the user
     *
     * @return HasMany<ApiKey, User>
     */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'user_id' );
    }

    /**
     * Get the app passwords for the user
     *
     * @return HasMany<AppPassword, User>
     */
    public function appPasswords(): HasMany
    {
        return $this->hasMany(AppPassword::class, "user_id" );
    }

    /**
     * Get all the customers for the user
     * @return BelongsToMany<Customer, User>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_to_users', 'user_id' )
            ->orderBy( 'cust.id' );
    }

    /**
     * Get all the customers for the user
     *
     * @return HasMany<CustomerToUser, User>
     */
    public function customerToUser(): HasMany
    {
        return $this->HasMany(CustomerToUser::class, 'user_id' );
    }

    /**
     * Scope a query to match active user only
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeActiveOnly( Builder $query ): Builder
    {
        return $query->where('disabled', false );
    }

    /**
     * Scope a query to match user by privs
     *
     * @param  Builder  $query
     * @param  int|null  $priv
     *
     * @return Builder
     */
    public function scopeByPrivs( Builder $query, ?int $priv = null ): Builder
    {
        return $query->select( 'user.*' )->leftJoin( 'customer_to_users AS c2u', 'c2u.user_id', 'user.id' )
            ->when( $priv, function( Builder $q, $priv ){
                return $q->where( 'c2u.privs', $priv );
            } )->distinct();
    }

    /**
     * Is the user of the named type?
     *
     * @return bool
     */
    public function isCustUser(): bool
    {
        return $this->privs() === self::AUTH_CUSTUSER;
    }

    /**
     * Is the user of the named type?
     * @return bool
     */
    public function isCustAdmin(): bool
    {
        return $this->privs() === self::AUTH_CUSTADMIN;
    }

    /**
     * Is the user of the named type?
     *
     * @return bool
     */
    public function isSuperUser(): bool
    {
        return $this->privs() === self::AUTH_SUPERUSER;
    }

    /**
     * The user's own preferred locale for the user interface.
     *
     * Returns null if they have not expressed a preference - it is up to the
     * caller (see IXP\Http\Middleware\SetLocale) to fall back to the
     * customer default and then the instance default.
     *
     * @return string|null
     */
    public function locale(): ?string
    {
        return $this->prefs[ 'locale' ] ?? null;
    }

    /**
     * The locale to render mail and notifications to this user in.
     *
     * Implementing HasLocalePreference means Laravel localises queued mail and
     * notifications for this recipient automatically - see
     * https://laravel.com/docs/localization
     *
     * Unlike locale(), this falls back through the customer default to the
     * instance default, as there is no request context to fall back to.
     *
     * @return string|null
     */
    #[\Override]
    public function preferredLocale(): ?string
    {
        return $this->locale() ?? $this->customer?->locale() ?? config( 'app.locale' );
    }

    /**
     * Set (or, with null, clear) the preferred locale.
     *
     * Does not save the model.
     *
     * @param   string|null $locale
     *
     * @return void
     */
    public function setLocale( ?string $locale ): void
    {
        $prefs = $this->prefs;

        if( $locale ) {
            $prefs[ 'locale' ] = $locale;
        } else {
            unset( $prefs[ 'locale' ] );
        }

        $this->prefs = $prefs;
    }

    /**
     * Get privilege from the table CustomerToUser
     *
     * @return int|null
     */
    public function privs(): ?int
    {
        return $this->currentCustomerToUser?->privs;
    }

    /**
     * Does 2fa need to be enforced for this user?
     *
     * @return bool
     */
    public function is2faEnforced(): bool
    {
        if( !config('google2fa.enabled') ) {
            return false;
        }

        return $this->privs() >= config( "google2fa.ixpm_2fa_enforce_for_users" )
            && ( !$this->user2FA || !$this->user2FA->isEnabled() );
    }

    /**
     * Check if the user is required to authenticate with 2FA for the current session
     *
     * @return bool
     */
    public function is2faAuthRequiredForSession(): bool
    {
        if( !config('google2fa.enabled') ) {
            return false;
        }

        if( !$this->user2FA || !$this->user2FA->isEnabled() ) {
            // If the user does not have 2fa configured or enabled but it is required, then return true:
            if( $this->is2faEnforced() ) {
                return true;
            }
            return false;
        }

        $authenticator = new Google2FAAuthenticator( request() );

        if( $authenticator->canPassWithoutOtp() ) {
            return false;
        }
        return true;
    }

    /**
     * Defines a relationship to query against the **current** customer-to-user
     * record for the user. Benefits from memoization instead of querying every
     * single time.
     *
     * This is a relation that relies on a composite key, which is why the subquery
     * is required.
     *
     * @return HasOne
     */
    public function currentCustomerToUser(): HasOne
    {
        return $this->hasOne(CustomerToUser::class, 'user_id')
            ->where('customer_id', function ($query) {
                $query->select('custid')
                    ->from($this->getTable() . " as search_users")
                    ->whereColumn('search_users.id', 'customer_to_users.user_id')
                    ->limit(1);
            });
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     *
     * @return void
     */
    #[\Override]
    public function sendPasswordResetNotification( #[\SensitiveParameter] $token ): void
    {
        event( new ForgotPasswordEvent( $token, $this ) );
    }

    /**
     * Get the "remember me" token value.
     *
     * // We have overridden Laravel's remember token functionality and do not rely on this.
     * // However, some Laravel functionality if triggered on this returning a non-false value
     * // to execute certain functionality. As such, we'll just return something random:
     *
     * @return string
     */
    #[\Override]
    public function getRememberToken(): string
    {
        // We have overridden Laravel's remember token functionality and do not rely on this.
        // However, some Laravel functionality if triggered on this returning a non-false value
        // to execute certain functionality. As such, we'll just return something random:
        return Str::random(60);
    }

    /**
     * Clear the failed password count and any login throttle.
     *
     * The current values are read under a row lock first. This instance may have been loaded before failed
     * attempts in other requests raised the stored count, and saving it as it is would then change nothing.
     */
    public function resetLockoutState(): bool
    {
        $cleared = [
            'password_fail_count'          => 0,
            'no_login_until'               => null,
            'password_last_fail_at'        => null,
            'logins_throttled_notified_at' => null,
        ];

        $saved = DB::transaction( function() use ( $cleared ) {
            $locked = self::whereId( $this->id )->lockForUpdate()->firstOrFail();
            return $locked->forceFill( $cleared )->save();
        } );

        // reflect the stored values on this instance without touching any other attribute
        $this->forceFill( $cleared )->syncOriginalAttributes( array_keys( $cleared ) );

        return $saved;
    }

    /**
     * Allow direct access to the 2FA secret code
     */
    #[\Override]
    public function __get( $key )
    {
        switch( $key ) {
            // google2fa Laravel bridge looking for 2fa secret
            case 'secret':
                return $this->user2FA->secret ?? null;
                break;
        }

        return parent::__get( $key );
    }

    /**
     * String to describe the model being updated / deleted / created
     *
     * @param Model $model
     *
     * @return string
     */
    public static function logSubject( Model $model ): string
    {
        return sprintf(
            "User [id:%d] '%s'",
            $model->id,
            $model->username,
        );
    }
}
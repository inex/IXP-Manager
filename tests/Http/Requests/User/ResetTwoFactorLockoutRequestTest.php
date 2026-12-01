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

namespace Tests\Http\Requests\User;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Request as RequestFacade;
use IXP\Http\Requests\User\ResetTwoFactorLockoutRequest;
use IXP\Models\Customer;
use IXP\Models\CustomerToUser;
use IXP\Models\User;
use Tests\Http\Requests\Trait\UsesFormRequest;
use Tests\TestCase;

class ResetTwoFactorLockoutRequestTest extends TestCase
{
    use UsesFormRequest;

    /**
     * Provide custom configuration early so 2FA routes are registered
     */
    public function postBootstrapLoadConfigurationHook( Application $app ): void
    {
        $app['config']->set( [ 'google2fa.enabled' => true ] );
    }

    public function testAuthorizeSuperUser(): void
    {
        $request = $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getSuperUser());
        $this->assertTrue($request->authorize());
    }

    public function testAuthorizeNoCustUsers(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getCustUser());
    }

    public function testAuthorizeNoGuest(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], null);
    }

    public function testAuthorizeCustAdminAndCustUserSameOrg(): void
    {
        $request = $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getCustAdminUser());
        $this->assertTrue($request->authorize());
    }

    public function testAuthorizeCustAdminCannotResetSuperUser(): void
    {
        // custadmin, superadmin in same organization
        $anotherSuperUser = $this->linkedToCustomer($this->anotherUser(), $this->getCustAdminUser()->customer, User::AUTH_SUPERUSER);

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => $anotherSuperUser,
        ], [], $this->getCustAdminUser());
    }

    public function testAuthorizeCustUsersDifferentOrg(): void
    {
        // custadmin, custuser in different organization
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetTwoFactorLockoutRequest::class, '2fa@reset-lockout-state', [
            'user' => User::whereUsername('hecustuser')->first(),
        ], [], $this->getCustAdminUser());
    }

    private function anotherUser(): User
    {
        $user = new User();
        $user->save();
        return $user;
    }

    private function linkedToCustomer(User $user, Customer $cust, int $privs): User
    {
        $c2u = new CustomerToUser();
        $c2u->user_id = $user->id;
        $c2u->customer_id = $cust->id;
        $c2u->privs = $privs;
        $c2u->save();
        return $user;
    }

}
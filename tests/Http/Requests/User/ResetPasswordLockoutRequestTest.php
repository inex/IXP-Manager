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
use IXP\Http\Requests\User\ResetPasswordLockoutRequest;
use Tests\Http\Requests\Trait\UsesFormRequest;
use Tests\TestCase;

class ResetPasswordLockoutRequestTest extends TestCase
{
    use UsesFormRequest;

    public function testAuthorizeAllowsSuperuser(): void
    {
        $request = $this->resolveFormRequest(ResetPasswordLockoutRequest::class, 'user@reset-password-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getSuperUser());

        $this->assertTrue( $request->authorize() );
    }

    public function testAuthorizeDeniesCustAdmin(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetPasswordLockoutRequest::class, 'user@reset-password-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getCustAdminUser());
    }

    public function testAuthorizeDeniesCustUser(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetPasswordLockoutRequest::class, 'user@reset-password-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], $this->getCustUser());
    }

    public function testAuthorizeDeniesGuest(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('This action is unauthorized.');

        $this->resolveFormRequest(ResetPasswordLockoutRequest::class, 'user@reset-password-lockout-state', [
            'user' => $this->getCustUser(),
        ], [], null);
    }
}

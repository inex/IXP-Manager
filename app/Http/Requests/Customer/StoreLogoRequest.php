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

namespace IXP\Http\Requests\Customer;

use Auth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ImageFile;
use IXP\Rules\TransparentBorder;

/**
 * Customer Logo Store Request
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 */
class StoreLogoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // This is just belt and braces. Real authorization is handled via:
        // 1. routes are defined in web-auth (or web-auth-superuser)
        // 2. routes are only defined if !config( 'ixp_fe.frontend.disabled.logo' )
        return Auth::check() && !config( 'ixp_fe.frontend.disabled.logo' );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return string[]
     *
     * @psalm-return array{logo: array{'required', ImageFile, ConditionalRules}, id: 'required|integer'}
     */
    public function rules(): array
    {
        $user = Auth::user();

        return [
            'logo'        => [
                'required',
                ImageFile::types(['png'])
                    // 2MB - not full POST size
                    ->max(2 * 1024)
                    // limit max size since we're processing in memory
                    ->dimensions( Rule::dimensions()->maxWidth(4000)->maxHeight( 4000 ) ),
                Rule::when( config( 'ixp_fe.logos.require_border_transparency' ) && !$user->isSuperUser(), new TransparentBorder( config( 'ixp_fe.logos.border_transparency_threshold' ) ) ),
            ],

            'id'          => 'required|integer',
        ];
    }
}
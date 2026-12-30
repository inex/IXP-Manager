<?php

namespace IXP\Http\Requests\RouteServerFilter;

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
use Illuminate\Foundation\Http\FormRequest;

use IXP\Models\{
    Customer,
    Router,
    RouteServerFilter,
    Vlan
};

use IXP\Rules\{
    IPv4Cidr,
    Ipv4SubnetSize,
    IPv6Cidr,
    Ipv6SubnetSize
};
/**
 * Store RouteServerFilter FormRequest
 *
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @category   Request\RouteServerFilter
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class Store extends FormRequest
{
    /**
     * The fields of the form that are stored.
     */
    public const array FIELDS = [ 'peer_id', 'vlan_id', 'protocol', 'advertised_prefix', 'received_prefix', 'action_advertise', 'action_receive' ];

    /**
     * Prepare the data for validation.
     *
     * A prefix is of one protocol, and the prefixes we receive depend on the peer. The form disables the prefixes that
     * do not apply, so they are not submitted. Set them, as otherwise what was stored before would be kept.
     *
     * @return void
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        if( !$this->protocol ) {
            $this->merge( [ 'advertised_prefix' => '*', 'received_prefix' => '*' ] );
        } elseif( $this->peer_id === '0' ) {
            $this->merge( [ 'received_prefix' => '*' ] );
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * 'All' is '0' for the peer and the LAN, and '*' for the prefixes. It must be chosen: these filters are used in the
     * route server configuration, so must never apply to more than was asked for because something is missing.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'peer_id' => [ 'required', 'integer',
                function( $attribute, $value, $fail ) {
                    if( (string)$value !== '0' && !Customer::find( $value ) ) {
                        return $fail( 'Customer is invalid / does not exist.' );
                    }
                }
            ],
            'vlan_id' => [ 'required', 'integer',
                function( $attribute, $value, $fail ) {
                    if( (string)$value !== '0' && !Vlan::find( $value ) ) {
                        return $fail( 'Vlan is invalid / does not exist.' );
                    }
                }
            ],
            'advertised_prefix'     => $this->prefixRules( $this->advertised_prefix ),
            'received_prefix'       => $this->prefixRules( $this->received_prefix ),
            'protocol'              => 'nullable|integer|in:' . implode( ',', array_keys( Router::$PROTOCOLS ) ),
            'action_advertise'      => 'nullable|string|max:250|in:' . implode( ',', array_keys( RouteServerFilter::$ADVERTISE_ACTION_TEXT ) ),
            'action_receive'        => 'nullable|string|max:250|in:' . implode( ',', array_keys( RouteServerFilter::$RECEIVE_ACTION_TEXT ) ),
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function attributes(): array
    {
        return [ 'peer_id' => 'peer', 'vlan_id' => 'LAN' ];
    }

    /**
     * 'All' is stored as null.
     *
     * @return void
     */
    #[\Override]
    protected function passedValidation(): void
    {
        foreach( [ 'peer_id' => '0', 'vlan_id' => '0', 'advertised_prefix' => '*', 'received_prefix' => '*' ] as $field => $all ) {
            if( (string)$this->input( $field ) === $all ) {
                $this->merge( [ $field => null ] );
            }
        }
    }

    /**
     * @return array
     */
    private function prefixRules( mixed $prefix ): array
    {
        if( $prefix === '*' ) {
            return [ 'required', 'string' ];
        }

        return [ 'required', 'string', 'max:43', ...( (string)$this->protocol === '4'
            ? [ new IPv4Cidr(), new Ipv4SubnetSize() ]
            : [ new IPv6Cidr(), new Ipv6SubnetSize() ]
        ) ];
    }
}

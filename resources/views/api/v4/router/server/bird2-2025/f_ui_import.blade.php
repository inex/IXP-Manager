@php
/*
 * Bird Route Server Configuration Template
 *
 *
 * You should not need to edit these files - instead use your own custom skins. If
 * you can't effect the changes you need with skinning, consider posting to the mailing
 * list to see if it can be achieved / incorporated.
 *
 * Skinning: https://docs.ixpmanager.org/latest/features/skinning/
 *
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

/**
 * $int contains:
 *
 *         [cid] => 999
 *         [cname] => Customer Name
 *         [cshortname] => shortname
 *         [autsys] => 65000
 *         [peeringmacro] => QWE              // or AS65500 if not defined
 *         [vliid] => 159
 *         [fvliid] => 00159                  // formatted %05d
 *         [address] => 192.0.2.123
 *         [bgpmd5secret] => qwertyui         // or false
 *         [as112client] => 1                 // if the member is an as112 client or not
 *         [rsclient] => 1                    // if the member is a route server client or not
 *         [maxprefixes] => 20
 *         [irrdbfilter] => 0/1               // if IRRDB filtering should be applied
 *         [rsmorespecifics] => 0/1           // if IRRDB filtering should allow more specifics
 *         [location_name] => Interxion DUB1
 *         [location_shortname] => IX-DUB1
 *         [location_tag] => ix1
 *
 *
 * Prevent announcement of a prefix to a peer

43760:0:peer-as

Announce a route to a certain peer

43760:1:peer-as

Prevent announcement of a prefix to all peers

43760:0:0

Announce a route to all peers

43760:1:0

INEX’s route server clusters also support BGP large community AS path prepending control on all peering LANs, using the following policy:
Description	Community
Prepend to peer AS once

43760:101:peer-as

Prepend to peer AS twice

43760:102:peer-as

Prepend to peer AS three times

43760:103:peer-as
 *
 *
 */

// Get all filters for this customer:
$filters = \IXP\Models\RouteServerFilterProd::whereCustomerId( $int['cid'] )
    ->where( 'enabled', 1 )
    ->where( fn( $query ) => $query->whereNull( 'vlan_id' )->orWhere( 'vlan_id', $int['vlanid'] ) )
    ->where( fn( $query ) => $query->whereNull( 'protocol' )->orWhere( 'protocol', $router->protocol ) )
    ->orderBy( 'order_by' )
    ->get();
@endphp
@if( $filters->count() )

    ########################################################################################
    ########################################################################################
    #
    # UI Based Filtering (import rules) - **WHAT THE RS IS LEARNING FROM THE MEMBER**
    #
    ########################################################################################
    ########################################################################################

@foreach( $filters as $filter )
@php
    $peer   = $filter->peer_id ? \IXP\Models\Customer::find( $filter->peer_id ) : null;
    $to     = $peer ? 'to ' . $peer->abbreviatedName : 'to all';
    $peerAs = $peer ? $peer->autsys : '0';
    $indent = $filter->advertised_prefix ? '        ' : '    ';
@endphp


@if( $filter->advertised_prefix )
    if ( net = {!! $filter->advertised_prefix !!} ) then {
@endif
@switch( $filter->action_advertise )
@case( 'NO_ADVERTISE' )
{!! $indent !!}# NO_ADVERTISE {!! $to !!}
{!! $indent !!}bgp_large_community.add( (routeserverasn,0,{!! $peerAs !!}) );
@break
@case( 'PREPEND_ONCE' )
{!! $indent !!}# PREPEND_ONCE {!! $to !!}
{!! $indent !!}bgp_large_community.add( (routeserverasn,101,{!! $peerAs !!}) );
@break
@case( 'PREPEND_TWICE' )
{!! $indent !!}# PREPEND_TWICE {!! $to !!}
{!! $indent !!}bgp_large_community.add( (routeserverasn,102,{!! $peerAs !!}) );
@break
@case( 'PREPEND_THRICE' )
{!! $indent !!}# PREPEND_THRICE {!! $to !!}
{!! $indent !!}bgp_large_community.add( (routeserverasn,103,{!! $peerAs !!}) );
@break
@endswitch
@if( $filter->advertised_prefix )
    }
@endif
@endforeach

    ########################################################################################
    # End UI Based Filtering - import rules
    ########################################################################################


@endif
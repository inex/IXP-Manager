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
@endphp

@php
    // NOTE: fvliid is used below to distinguish between multiple VLAN interfaces
    //   for the same customer in the same peering LAN
@endphp

@foreach( $ints as $int )
@php // do not set up a session to ourselves! @endphp
@continue( $int['autsys'] == $router->asn )

### AS{!! $int['autsys'] !!} - {!! $int['cname'] !!} - VLAN Interface #{!! $int['vliid'] !!}
table t_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!};

@php
    // It turns out that Nick's code for the prefix analysis tool actually requires a filter
    // followed by a neighbour in order. So, for now, we'll have multiple filters for customers
    // with >1 connection on the same lan
@endphp

filter f_import_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!}
prefix set allnet;
int set allas;
{
    if !(avoid_martians()) then
            reject;

    # Route servers peering with route servers will cause the universe
    # to collapse.  Recommend evasive manoeuvers.
    if (bgp_path.first != {!! $int['autsys'] !!} ) then
            reject;

@php
    // Only do filtering if this is enabled per client:
    $asns = [];
    $prefixes = [];
@endphp
@if( $int['irrdbfilter'] ?? true )
@php
    $asns = \IXP\Models\Aggregators\IrrdbAggregator::asnsForRouterConfiguration( $int[ 'cid' ], $router->protocol );
@endphp
@if( count( $asns ) )

    allas = [ {!! ViewHelper::softwrap( $asns, 10, ", ", ",", 16 ) !!} ];

@else

    allas = [ {!! $int['autsys'] !!} ];

@endif

    if !(bgp_path.last ~ allas) then
           reject;

@php
    $prefixes = \IXP\Models\Aggregators\IrrdbAggregator::prefixesForRouterConfiguration( $int[ 'cid' ], $router->protocol );
@endphp
@if( count( $prefixes ) )

    allnet = [ {!! implode( ', ',
            $int['rsmorespecifics']
                    ? BirdHelper::prefixExactToLessSpecific( $prefixes, $router->protocol, config( 'ixp.irrdb.min_v' . $router->protocol . '_subnet_size' ) )
                    : $prefixes
                ) !!} ];

    if ! (net ~ allnet) then
            reject;

@else

        # Deny everything because the IRR database returned nothing
        reject;

@endif

@else

        # This ASN was configured not to use IRRDB filtering
@endif

    # RFC 8326 - facilitate Graceful BGP Session Shutdown
    if (65535, 0) ~ bgp_community then bgp_local_pref = 0;

    accept;
}

protocol pipe pp_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!} {
        description "Pipe for AS{!! $int['autsys'] !!} - {!! $int['cname'] !!} - VLAN Interface {!! $int['vliid'] !!}";
        table master;
        mode transparent;
        peer table t_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!};
        import filter f_import_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!};
        export where ixp_community_filter({!! $int['autsys'] !!});
}

protocol bgp pb_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!} from tb_rsclient {
        description "AS{!! $int['autsys'] !!} - {!! $int['cname'] !!}";
        neighbor {!! $int['address'] !!} as {!! $int['autsys'] !!};
        import limit {!! $int['maxprefixes'] !!} action restart;
        table t_{!! $int['fvliid'] !!}_as{!! $int['autsys'] !!};
        @if( $int['bgpmd5secret'] && !$router->skip_md5 )password "{!! $int['bgpmd5secret'] !!}";@endif

}

@endforeach

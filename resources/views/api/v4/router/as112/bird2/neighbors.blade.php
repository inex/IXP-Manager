
function fn_import ( int remote_as ) -> bool
{
    if !(avoid_martians()) then {
        return false;
    }

    # Belt and braces: must have at least one ASN in the path
    if( bgp_path.len < 1 ) then {
        return false;
    }

    # Belt and braces: no one needs an ASN path with > 64 hops, that's just broken
    if( bgp_path.len > 64 ) then {
        return false;
    }

    @if( $router->rpki )

    # RPKI check - deny invalids
    if( roa_check( t_roa ) = ROA_INVALID ) then {
        print "Ignore RPKI invalid ", net, " for ASN ", bgp_path.last;
        return false;
    }

    @else

    # Skipping RPKI check, protocol not enabled.

    @endif

    return true;
}

@foreach( $ints as $int )
@php // do not set up a session to ourselves! @endphp
@continue( $int['autsys'] == $router->asn )

protocol bgp pb_as{!! $int['autsys'] !!}_vli{!! $int['vliid'] !!}_ipv{!! $int['protocol'] ?? 4 !!} {
        description "AS{!! $int['autsys'] !!} - {!! $int['cname'] !!}";
        local as routerasn;
        source address routeraddress;
        neighbor {!! $int['address'] !!} as {!! $int['autsys'] !!};
        strict bind yes;
        enforce first as {!! $int['is_route_server'] ? 'off' : 'on' !!};
@if( config('app.env') === 'vagrant' )
        multihop;        # needed for loopback interface binding
@endif
        ipv{!! $int['protocol'] ?? 4 !!} {
@if( $int['is_route_server'] )
            # peer is route server at own IXP => prefixes already validated by route server
            import all;
@else
            import where fn_import( {!! $int['autsys'] !!} );
            import limit {!! $int['maxprefixes'] !!} action restart;
@endif
            export where proto = "static_as112";
        };
        @if( $int['bgpmd5secret'] && !$router->skip_md5 )password "{!! $int['bgpmd5secret'] !!}";@endif

}

@endforeach

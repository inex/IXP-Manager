
@foreach( $ints as $int )
@php // do not set up a session to ourselves! @endphp
@continue( $int['autsys'] === $router->asn )

protocol bgp pb_as{!! $int['autsys'] !!}_vli{!! $int['vliid'] !!}_ipv{!! $int['protocol'] ?? 4 !!} {
        description "AS{!! $int['autsys'] !!} - {!! $int['cname'] !!}";
        local as routerasn;
        source address routeraddress;
@if( config('app.env') === 'vagrant' )
        multihop;        # needed for loopback interface binding
@endif
        neighbor {!! $int['address'] !!} as {!! $int['autsys'] !!};
        import filter f_import_policy;
        export where proto = "static_as112";
        import limit {!! $int['maxprefixes'] !!} action restart;
        @if( $int['bgpmd5secret'] && !$router->skip_md5 )password "{!! $int['bgpmd5secret'] !!}";@endif

}

@endforeach

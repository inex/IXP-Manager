    # blade export filter of a skin for AS{!! $int['autsys'] !!}, IPv{!! $router->protocol !!}
    if ( bgp_path.len > 1 && net.len < 24 ) then bgp_community.add( (0,{!! $int['autsys'] !!}) );

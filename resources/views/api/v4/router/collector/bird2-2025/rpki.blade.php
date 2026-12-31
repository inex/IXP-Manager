

########################################################################################
########################################################################################
#
# RPKI protocol configuration
#
########################################################################################
########################################################################################

@if( $router->rpki && config( 'ixp.rpki.rtr1.host' ) )

roa{!! $router->protocol !!} table t_roa;

protocol rpki rpki1 {

    roa{!! $router->protocol !!} { table t_roa; };

    remote "{!! config( 'ixp.rpki.rtr1.host' ) !!}" port {!! config( 'ixp.rpki.rtr1.port' ) !!};
@if( config( 'ixp.rpki.rtr1.min_version' ) !== null )
    min version {!! (int)config( 'ixp.rpki.rtr1.min_version' ) !!};
@endif
@if( config( 'ixp.rpki.rtr1.max_version' ) !== null )
    max version {!! (int)config( 'ixp.rpki.rtr1.max_version' ) !!};
@endif

}

    @if( config( 'ixp.rpki.rtr2.host' ) )

protocol rpki rpki2 {

    roa{!! $router->protocol !!} { table t_roa; };

    remote "{!! config( 'ixp.rpki.rtr2.host' ) !!}" port {!! config( 'ixp.rpki.rtr2.port' ) !!};
@if( config( 'ixp.rpki.rtr2.min_version' ) !== null )
    min version {!! (int)config( 'ixp.rpki.rtr2.min_version' ) !!};
@endif
@if( config( 'ixp.rpki.rtr2.max_version' ) !== null )
    max version {!! (int)config( 'ixp.rpki.rtr2.max_version' ) !!};
@endif

}

    @endif

@else

    @if( $router->rpki )

        # RPKI is enabled but no RPKI routers configured in your .env file.

    @else

        # RPKI not enabled for this router

    @endif

@endif

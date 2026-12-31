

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

/*
 * RPKI check for the path
 *
 * return: true means the filter should stop processing, false means keep processing
 */
function filter_rpki() -> bool
{
    # RPKI check
    if( roa_check( t_roa ) = ROA_INVALID ) then {
        print "Tagging invalid ROA ", net, " for ASN ", bgp_path.last;
        bgp_large_community.add( IXP_LC_FILTERED_RPKI_INVALID );
        return true;
    }

    if( roa_check( t_roa ) = ROA_VALID ) then {
        bgp_large_community.add( IXP_LC_INFO_RPKI_VALID );
        return true;
    }

    # RPKI unknown, keep checking and mark as unknown for info
    bgp_large_community.add( IXP_LC_INFO_RPKI_UNKNOWN );

    return false;
}

@else

    @if( $router->rpki )

# RPKI is enabled but not RPKI routers configured in your .env file.

    @else

# RPKI not enabled for this router

    @endif

@endif


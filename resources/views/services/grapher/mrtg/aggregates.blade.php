@php
/*
    MRTG Configuration Templates

    Please see: https://docs.ixpmanager.org/latest/grapher/mrtg/

    You should not need to edit these files - instead use your own custom skins. If
    you can't effect the changes you need with skinning, consider posting to the mailing
    list to see if it can be achieved / incorporated.

    Skinning: https://docs.ixpmanager.org/latest/features/skinning/ */
@endphp

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################
###
###
###
### AGGREGATE GRAPHS
###
### Source:    {!! View::getFinder()->find( 'services/grapher/mrtg/aggregates' ) !!}
###
#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

@foreach( $data[ 'infras' ] as $infraid => $infra )
@continue( !isset( $data[ 'infraports' ][ $infra->id ] ) )

@include( 'services/grapher/mrtg/target', [
                'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                'mrtgPrefix'   => sprintf( "ixp%03d-infra%03d", 1, $infra->id ),
                'portIds'      => $data['infraports'][ $infra->id ],
                'data'         => $data,
                'graphTitle'   => sprintf( config('identity.orgname') . " %%s / second on %s", $infra->name ),
                'directory'    => sprintf( "infras/%03d", $infraid ),
                'maxbytes'     => $data['infraports_maxbytes'][ $infraid ],
            ] )
@endforeach


@if( isset( $data['ixpports'] ) )

@include( 'services/grapher/mrtg/target', [
                'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                'mrtgPrefix'   => sprintf( "ixp%03d", 1 ),
                'portIds'      => $data['ixpports'],
                'data'         => $data,
                'graphTitle'   => sprintf( config('identity.orgname') . " - %%s / second" ),
                'directory'    => sprintf( "ixp" ),
                'maxbytes'     => $data['ixpports_maxbytes'],
            ] )
@endif

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

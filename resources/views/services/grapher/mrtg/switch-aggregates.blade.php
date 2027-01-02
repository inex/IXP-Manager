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
### SWITCH AGGREGATE GRAPHS
###
### Source:    {!! View::getFinder()->find( 'services/grapher/mrtg/switch-aggregates' ) !!}
###
#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

@foreach( $data['sws'] as $switchid => $switch )
@continue( !isset( $data[ 'swports' ][ $switch->id ] ) )

@include( 'services/grapher/mrtg/target', [
                'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                'mrtgPrefix'   => sprintf( "switch-aggregate-%05d", $switch->id ),
                'portIds'      => $data[ 'swports' ][ $switch->id ],
                'data'         => $data,
                'graphTitle'   => sprintf( config('identity.orgname') . " - Peering %%s / second on %s", $switch->name ),
                'directory'    => sprintf( "switches/%03d", $switchid ),
                'maxbytes'     => $data[ 'swports_maxbytes' ][ $switchid ],
            ] )
@endforeach


#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

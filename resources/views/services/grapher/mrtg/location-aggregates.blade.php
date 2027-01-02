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
### LOCATION AGGREGATE GRAPHS
###
### Source:    {!! View::getFinder()->find( 'services/grapher/mrtg/location-aggregates' ) !!}
###
#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

@foreach( $data['locs'] as $locationid => $location )
@continue( !isset( $data[ 'locports' ][ $location->id ] ) )

@include( 'services/grapher/mrtg/target', [
                'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                'mrtgPrefix'   => sprintf( "location-aggregate-%05d", $location->id ),
                'portIds'      => $data[ 'locports' ][ $location->id ],
                'data'         => $data,
                'graphTitle'   => sprintf( config('identity.orgname') . " - Peering %%s / second on %s", $location->name ),
                'directory'    => sprintf( "locations/%03d", $locationid ),
                'maxbytes'     => $data[ 'locports_maxbytes' ][ $locationid ],
            ] )
@endforeach


#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

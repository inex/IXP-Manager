@php
/*
    MRTG Configuration Templates

    Please see: https://docs.ixpmanager.org/latest/grapher/mrtg/

    You should not need to edit these files - instead use your own custom skins. If
    you can't effect the changes you need with skinning, consider posting to the mailing
    list to see if it can be achieved / incorporated.

    Skinning: https://docs.ixpmanager.org/latest/features/skinning/
*/
@endphp

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################
###
###
###
### Core Bundle Ports 
###
### Source:    {!! View::getFinder()->find( 'services/grapher/mrtg/core-bundles' ) !!}
###
#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

@foreach( $data['cbs'] as $cb )
@php
    $cbmaxbytes = 0;
@endphp

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################
###
### Core Bundle: {!! $cb->description !!}
###


@continue( !isset( $data['cbports'][$cb->id] ) )
@php // individual Core Bundle links: @endphp
@foreach( $data[ 'cbports' ][ $cb->id ] as $clid )
@foreach( [ 'sidea', 'sideb' ] as $side )
@php
    $piid = $clid[$side];

    $cbmaxbytes += $data['pis'][$piid]->detectedSpeed() * 1000000 / 8;
@endphp

@include( 'services/grapher/mrtg/target', [
                        'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                        'mrtgPrefix'   => sprintf( "cl%05d-%s", $piid, $side ),
                        'portIds'      => [ $piid ],
                        'data'         => $data,
                        'graphTitle'   => sprintf( "%s -- %s -- %s -- %s -- %%s / second",
                                $data['cbs'][$cb->id]->graph_title,
                                ( $side === 'sidea' ) ? 'Side A' : 'Side B',
                                $data['pis'][$piid]->switchPort->name,
                                $data['pis'][$piid]->switchPort->switcher->name
                            ),
                        'directory'    => sprintf("corebundles/%05d/ints", $cb->id),
                        'maxbytes'     => $data['pis'][ $piid ]->detectedSpeed() * 1000000 / 8, // Mbps * bps / to bytes
                        ] )



@endforeach
@endforeach
@php // aggregates @endphp
@foreach( [ 'sidea', 'sideb' ] as $side )

@include( 'services/grapher/mrtg/target', [
                    'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                    'mrtgPrefix'   => sprintf( "cb-aggregate-%05d-%s", $cb->id, $side ),
                    'portIds'      => $data[ 'cbbundles' ][ $cb->id ][ $side ],
                    'data'         => $data,
                    'graphTitle'   => sprintf( "%s -- %s -- %%s / second",
                        $data['cbs'][ $cb->id ]->graph_title,
                        ( $side === 'sidea' ) ? 'Side A' : 'Side B'
                    ),
                    'directory'    => sprintf("corebundles/%05d", $cb->id ),
                    'maxbytes'     => $cbmaxbytes,
                    ] )



@endforeach
@endforeach

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

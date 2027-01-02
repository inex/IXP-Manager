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
### MEMBER PORTS
###
### Source:    {!! View::getFinder()->find( 'services/grapher/mrtg/member-ports' ) !!}
###
#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

@foreach( $data['custs'] as $c )
@php
    $custmaxbytes = 0;
@endphp

#####################################################################################################################
#####################################################################################################################
#####################################################################################################################
###
### MEMBER PORT: {!! $c->getFormattedName() !!}###


@continue( !isset( $data[ 'custports' ][ $c->id ] ) )
@php // individual member ports: @endphp
@foreach( $data[ 'custports' ][ $c->id ] as $piid )
@php
    $custmaxbytes += $data[ 'pis' ][ $piid ]->detectedSpeed() * 1000000 / 8;
@endphp

@include( 'services/grapher/mrtg/target', [
                    'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                    'mrtgPrefix'   => sprintf( "pi%05d", $piid ),
                    'portIds'      => [ $piid ],
                    'data'         => $data,
                    'graphTitle'   => sprintf( "%s -- %s -- %s -- %%s / second", $c->abbreviatedName, $data['pis'][$piid]->switchPort->name,
                            $data['pis'][$piid]->switchPort->switcher->name
                        ),
                    'directory'    => sprintf("members/%x/%05d/ints", $c->id % 16, $c->id ),
                    'maxbytes'     => $data['pis'][$piid]->detectedSpeed() * 1000000 / 8, // Mbps * bps / to bytes
                ] )



@endforeach
@php // individual LAG aggregates @endphp
@if( isset( $data['custlags'][$c->id] ) )
@foreach( $data['custlags'][$c->id] as $viid => $pis )
@php
    $lagmaxbytes = 0;
@endphp
@foreach( $pis as $piid )
@php
    $lagmaxbytes += $data['pis'][$piid]->detectedSpeed() * 1000000 / 8;
@endphp
@endforeach

@include( 'services/grapher/mrtg/target', [
                        'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                        'mrtgPrefix'   => sprintf( "vi%05d", $viid ),
                        'portIds'      => $pis,
                        'data'         => $data,
                        'graphTitle'   => sprintf( "%s -- LAG Aggregate %%s / second", $c->abbreviatedName ),
                        'directory'    => sprintf( "members/%x/%05d/lags", $c->id % 16, $c->id ),
                        'maxbytes'     => $lagmaxbytes,
                    ] )



@endforeach
@endif
@php // overall aggregate @endphp

@include( 'services/grapher/mrtg/target', [
                'trafficTypes' => \IXP\Utils\Grapher\Mrtg::TRAFFIC_TYPES,
                'mrtgPrefix'   => sprintf( "aggregate-%05d", $c->id ),
                'portIds'      => $data['custports'][ $c->id ],
                'data'         => $data,
                'graphTitle'   => sprintf( "%s -- IXP Total Aggregate -- %%s / second", $c->abbreviatedName ),
                'directory'    => sprintf("members/%x/%05d", $c->id % 16, $c->id),
                'maxbytes'     => $custmaxbytes,
            ] )



@endforeach


#####################################################################################################################
#####################################################################################################################
#####################################################################################################################

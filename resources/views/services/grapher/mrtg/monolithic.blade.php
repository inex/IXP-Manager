@php
/*
    MRTG Configuration Templates

    Please see: https://docs.ixpmanager.org/latest/grapher/mrtg/

    You should not need to edit these files - instead use your own custom skins. If
    you can't effect the changes you need with skinning, consider posting to the mailing
    list to see if it can be achieved / incorporated.

    Skinning: https://docs.ixpmanager.org/latest/features/skinning/
    */

    $now = microtime(true);
@endphp
@include( 'services/grapher/mrtg/header' )

@include( 'services/grapher/mrtg/custom-header' )


@include( 'services/grapher/mrtg/aggregates' )


@include( 'services/grapher/mrtg/location-aggregates' )


@include( 'services/grapher/mrtg/switch-aggregates' )


@include( 'services/grapher/mrtg/trunks' )


@include( 'services/grapher/mrtg/member-ports' )


@include( 'services/grapher/mrtg/core-bundles' )

@include( 'services/grapher/mrtg/custom-footer' )




@include( 'services/grapher/mrtg/footer', [ 'gentime' => microtime(true) - $now ] )

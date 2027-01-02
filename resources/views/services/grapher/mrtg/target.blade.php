@foreach( $trafficTypes as $ttype => $trafficType )
@php
    $mrtglabel = "{$mrtgPrefix}-{$ttype}";
    $targets   = [];

    foreach( $portIds as $piid ) {
        $port       = $data['pis'][$piid]->switchPort;
        $targets[]  = substr( $port->{$trafficType['in']}(), 1 ) . '#' . $port->ifnameToSNMPIdentifier()
            . '&' . substr( $port->{$trafficType['out']}(), 1 ) . '#' . $port->ifnameToSNMPIdentifier()
            . ':' . GrapherHelper::escapeCommunityForMrtg( $port->switcher->snmppasswd ) . '@' . $port->switcher->hostname . ':::::2';
    }
@endphp

#####################################################################################################################
#
# {!! $mrtglabel !!}
#

Target[{!! $mrtglabel !!}]:    {!! ( count( $targets ) > 1 ? "\n          " : '' ) . implode( " + \n          ", $targets ) !!}
Title[{!! $mrtglabel !!}]:     {!! sprintf( $graphTitle, $trafficType['name'] ) !!}
Options[{!! $mrtglabel !!}]:   {!! $trafficType['options'] . ( strlen( $trafficType['options'] ) ? ' , ' : ' ' ) !!}pngdate
YLegend[{!! $mrtglabel !!}]:   {!! $trafficType['name'] !!} / Second
MaxBytes[{!! $mrtglabel !!}]:  {!! $ttype === IXP\Services\Grapher\Graph::CATEGORY_BITS ? $maxbytes : round( $maxbytes / 64 ) !!}
{!! isset( $directory ) ? "Directory[{$mrtglabel}]: {$directory}" : '' !!}

@endforeach

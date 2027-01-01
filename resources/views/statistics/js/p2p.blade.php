@include( 'layouts/page-script', [
    'script' => 'statistics/p2p',
    'data'   => collect( $srcVlis )->map( fn( $vli ) => [
        'id'   => $vli->id,
        'vlan' => $vli->vlan->name,
        'ipv4' => $vli->ipv4enabled ? ( $vli->ipv4Address->address ?? 'No IP - VLI ID: ' . $vli->id ) : null,
        'ipv6' => $vli->ipv6enabled ? ( $vli->ipv6Address->address ?? 'No IP - VLI ID: ' . $vli->id ) : null,
    ] )->values(),
] )

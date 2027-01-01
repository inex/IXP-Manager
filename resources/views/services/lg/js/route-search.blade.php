@include( 'layouts/page-script', [
    'script' => 'lg/route-search',
    'data'   => [
        'url'       => url( 'lg/' . $lg->router()->handle . '/route' ),
        'tables'    => $content->symbols->{'routing table'},
        'protocols' => $content->symbols->protocol,
        'masters'   => [ 'master' . substr( $lg->router()->protocol(), -1 ), 'master' ], // Bird 2 has one for each protocol
    ],
] )

@include( 'layouts/page-script', [
    'script' => 'infrastructure/list',
    'data'   => [
        'url' => route( 'ixpmanager-users/ixf-ids' ),
        'ids' => collect( $data[ 'rows' ] )->pluck( 'ixf_ix_id' )->all(),
    ],
] )

@php
    // what was chosen in a form that had mistakes, or else what is saved
    $object = $data[ 'params' ][ 'object' ];
    $chosen = fn( string $field ): ?int => (int)( Request::old() ? Request::old( $field ) : $object?->$field ) ?: null;
@endphp
@include( 'layouts/page-script', [
    'script' => 'infrastructure/edit',
    'data'   => [
        'ixf'       => [ 'url' => url( 'ix-f/ixp' ),     'chosen' => $chosen( 'ixf_ix_id' ) ],
        'peeringdb' => [ 'url' => url( 'peeringdb/ix' ), 'chosen' => $chosen( 'peeringdb_ix_id' ) ],
    ],
] )

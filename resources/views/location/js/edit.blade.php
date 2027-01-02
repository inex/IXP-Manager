@php
    // what was chosen in a form that had mistakes, or else what is saved
    $object = $data[ 'params' ][ 'object' ];
    $chosen = fn( string $field ): ?int => (int)( Request::old() ? Request::old( $field ) : $object?->$field ) ?: null;
@endphp
@include( 'layouts/page-script', [
    'script' => 'location/edit',
    'data'   => [ 'url' => url( 'peeringdb/fac' ), 'chosen' => $chosen( 'pdb_facility_id' ) ],
] )

@if( $data[ 'params' ][ 'isAdd' ] )
    @include( 'layouts/page-script', [
        'script' => 'switch-port/add',
        'data'   => [ 'wasSent' => old( 'numfirst' ) !== null && old( 'numports' ), 'errors' => $errors->getMessages() ],
    ] )
@endif

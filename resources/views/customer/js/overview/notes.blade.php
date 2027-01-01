@include( 'layouts/page-script', [
    'script' => 'customer/notes',
    'data'   => [
        'isOpen'    => $tab === 'notes',
        'notesUrl'  => route( 'customer@overview', [ 'cust' => $c->id, 'tab' => 'notes' ] ),
        'pingUrl'   => route( 'customer-notes@ping', $isSuperUser ? [ 'c' => $c->id ] : [] ),
        'createUrl' => route( 'customer-notes@create', [ 'cust' => $c->id ] ),
        'getUrl'    => url( 'api/v4/customer-note/get' ),
    ],
] )

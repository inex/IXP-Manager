@include( 'layouts/page-script', [
    'script' => 'patch-panel-port/actions',
    'data'   => [
        'heading'  => '### ' . now()->format( 'Y-m-d' ) . ' - ' . Auth::getUser()->username . " \n\n\n",
        'portUrl'  => url( 'admin/api/v4/patch-panel-port/deep' ),
        'notesUrl' => url( 'admin/patch-panel-port/notes' ),
        'fileUrl'  => url( 'admin/patch-panel-port/file' ),
        'maxSize'  => ViewHelper::maxFileUploadSize(),
    ],
] )

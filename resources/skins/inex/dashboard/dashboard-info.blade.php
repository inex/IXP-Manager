@if( !config( 'ixp_fe.frontend.disabled.docstore' ) )
    <div class="alert alert-info mb-16" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center"><i class="fa fa-info-circle fa-2x "></i></div>
            <div class="flex-grow-1 ms-3">
                A document store, to facilitate transparency and sharing of documents, with the members, by the INEX Board of directors, can be accessed via the
                <i>Member Information</i> menu item above or by <a href="{{ route('docstore-dir@list', ['dir' => 1 ] ) }}">clicking here</a>. This document store will be
                populated with future Board, AGM and EGM meeting minutes, on an ongoing basis.
            </div>
        </div>
    </div>
@endif

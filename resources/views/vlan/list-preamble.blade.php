@if( isset( $feParams->infra ) )
    <div class="alert alert-info mt-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center">
                <i class="fa fa-info-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3 d-flex">
                <div class="me-auto">
                    Only showing {{ ( isset( $feParams->publicOnly ) and $feParams->publicOnly ) ? ' public ' : '' }}
                    VLANs for: <b>{{ $feParams->infra->name }}</b>.
                </div>

                <div class="btn-group btn-group-sm" role="group">
                    @if( isset( $feParams->publicOnly ) and $feParams->publicOnly )
                        <a href="{{ route( $feParams->route_prefix . '@infra',       [ 'infra' => $feParams->infra->id ] ) }}" class='btn btn-info'>
                            Include Private
                        </a>
                    @else
                        <a href="{{ route( $feParams->route_prefix . '@infraPublic', [ 'infra' => $feParams->infra->id, 'public' => 1 ] ) }}" class='btn btn-info'>
                            Public Only
                        </a>
                    @endif
                    <a href="{{ route( $feParams->route_prefix . '@list' ) }}" class='btn btn-info'>
                        Show All VLANs
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
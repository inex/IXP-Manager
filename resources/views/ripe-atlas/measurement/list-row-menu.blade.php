<div class="btn-group btn-group-sm">
    <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>

    @if( $row[ 'atlas_result_id' ] )
        <a class="btn btn-white {{ $row[ 'atlas_result_id' ] ?: 'disabled' }}"  href="{{ route( 'ripe-atlas/results@view', [ 'id' => $row[ 'atlas_result_id' ] ] ) }}" title="Show atlas result">
            <i class="fa fa-file-lines"></i>
        </a>
    @endif
</div>
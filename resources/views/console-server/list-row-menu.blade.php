<div class="btn-group btn-group-sm">
    <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>

    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
            <i class="fa fa-pencil"></i>
        </a>
        <a class="btn btn-white" id='d2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
            <i class="fa fa-trash"></i>
        </a>
    @endif

    <a class="btn btn-white" href="{{ route('console-server-connection@listPort' , [ 'cs' => $row[ 'id' ] ] ) }}" title="List Console Server Connections">
        <i class="fa fa-list"></i>
    </a>
</div>
<div class="btn-group btn-group-sm">
    <a class="btn btn-white" href="{{ route( $feParams->route_prefix . '@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>
    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
        <a id="e2f-list-edit-{{ $row[ 'id' ] }}" class="btn btn-white" href="{{ route( $feParams->route_prefix . '@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
            <i class="fa fa-pencil"></i>
        </a>

        <button class="btn btn-white dropdown-toggle" type="button" id="e2f-list-delete-dd-{{ $row[ 'id' ] }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-trash"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" id='e2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}" title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                Delete the VLAN
            </a>
            <a class="dropdown-item" href="{{ route( 'ip-address@delete-by-network' , [ 'vlan' => $row['id']  ] ) }}">
                Delete IP Addresses
            </a>
        </ul>
    @endif
</div>
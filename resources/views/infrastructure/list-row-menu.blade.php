<div class="btn-group btn-group-sm">
    <a class="btn btn-white" href="{{ route($feParams->route_prefix . '@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>
    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
        <a id="e2f-list-edit-{{ $row[ 'id' ] }}" class="btn btn-white" href="{{ route($feParams->route_prefix . '@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
            <i class="fa fa-pencil"></i>
        </a>
        <a class="btn btn-white" id='e2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
            <i class="fa fa-trash"></i>
        </a>
    @endif

    <button class="btn btn-white dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
    <ul class="dropdown-menu dropdown-menu-end">
        <a class="dropdown-item" href="{{ route( 'switch@list',          [ 'reset' => 1, 'infra' => $row[ 'id' ] ] ) }}">
            View Switches
        </a>
        <a class="dropdown-item" href="{{ route( 'vlan@infra' ,          [ 'reset' => 1, 'infra' => $row['id'] ]   ) }}">
            View All VLANs
        </a>
        <a class="dropdown-item" href="{{ route( "vlan@infraPublic",     [ 'reset' => 1, 'infra' => $row['id'], 'public' => 1 ]   ) }}">
            View Public VLANs
        </a>
        <a class="dropdown-item" href="{{ route( "vlan@privateInfra",    [ 'reset' => 1, 'infra' => $row['id'] ]   ) }}">
            View Private VLANs
        </a>
    </ul>
</div>
<div class="btn-group btn-group-sm">

    <a class="btn btn-white" id="d2f-list-view-{{ $row[ 'id' ] }}" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>
    <a class="btn btn-white" id="d2f-list-edit-{{ $row[ 'id' ] }}" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $row[ 'id' ] ] ) }}" title="Edit">
        <i class="fa fa-pencil"></i>
    </a>
    <a class="btn btn-white" id='d2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
        <i class="fa fa-trash"></i>
    </a>
    <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
    <div class="dropdown-menu dropdown-menu-end">
        <h6 class="dropdown-header">
            SNMP Actions
        </h6>
        <a class="dropdown-item {{ !$row[ "active" ] ? ' disabled ' : '' }}" href="{{ route( "switch-port@snmp-poll", [ "switch" => $row[ 'id' ] ] ) }}">
            View / Edit Ports
        </a>

        <a class="dropdown-item {{ !$row[ "active" ] ? ' disabled ' : '' }}" href="{{ route( "switch-port@list-op-status", [ "switch" => $row[ 'id' ] ] ) }}">
            Live Port States
        </a>
        <div class="dropdown-divider"></div>
        <h6 class="dropdown-header">
            Database Actions
        </h6>
        <a class="dropdown-item" href="{{ route( "switch-port@list", [ "reset" => 1, "switchid" => $row[ 'id' ] ] ) }}">
            View / Edit Ports
        </a>
        <a class="dropdown-item {{ !$row[ "mauSupported" ] ? ' disabled ' : '' }}" href="{{ route( "switch-port@list-mau", [ "switch" => $row[ 'id' ] ] ) }} ">
            Port MAU Detail
        </a>
        <a class="dropdown-item" href="{{ route( "switch@port-report", [ "switch" => $row[ 'id' ] ] ) }}">
            Port Report
        </a>
    </div>
</div>
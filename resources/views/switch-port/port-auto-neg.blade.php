@if( !$mauAutoNegAdminState )
    <span class="badge badge-info">
        Not Supported / Disabled
    </span>
@elseif( $mauAutoNegAdminState )
    <span class="badge badge-success">
        Enabled
    </span>
@else
    <span class="badge badge-danger">
        Disabled
    </span>
@endif
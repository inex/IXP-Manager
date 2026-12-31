@if( !$mauAutoNegAdminState )
    <span class="badge text-bg-info">
        Not Supported / Disabled
    </span>
@elseif( $mauAutoNegAdminState )
    <span class="badge text-bg-success">
        Enabled
    </span>
@else
    <span class="badge text-bg-danger">
        Disabled
    </span>
@endif
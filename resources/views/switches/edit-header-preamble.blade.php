<div class="btn-group btn-group-sm" role="group">
    @if( Route::has( $feParams->route_prefix . '@list' ) )
        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@list') }}">
            <span class="fa fa-table-list"></span>
        </a>
    @endif
    <a title="add SNMP" class="btn btn-white" href="{{ route($feParams->route_prefix.'@create-by-snmp') }}">
        <span class="fa fa-plus"></span>
    </a>
</div>
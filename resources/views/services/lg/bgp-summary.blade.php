@extends( 'services/lg/layout' )

@use( 'Illuminate\Support\Js' )
    @section( 'title' )
        <small>BGP Protocol Summary</small>
    @endsection
@section( 'content' )
    @parent
    <table class="table table-striped table-sm font-monospace" style="font-size: 14px;width: 100%;" id="bgpsummary" data-ixp-list data-paging="false" data-order='[[ 2, "asc" ]]' data-language='{ "emptyTable": "No BGP sessions found" }' >
        <thead class="table-light">
            <tr>
                <th data-type="ip-address">
                    Neighbor
                </th>
                <th>
                    Description
                </th>
                <th class="text-end">
                    ASN&nbsp;
                </th>
                <th data-orderable="false">
                    Table
                </th>
                <th class="text-end">
                    PfxLimit&nbsp;
                </th>
                <th class="text-end">
                    State/PfxRcd&nbsp;
                </th>
                <th class="text-end">
                    PfxExp&nbsp;
                </th>
                <th>
                    Actions
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach( $content->protocols as $name => $p )

                <tr {!! $p->state === 'up' ? '' : 'class="warning"' !!}>
                    <td class="pe-4">
                        {{ $p->neighbor_address }}
                    </td>
                    <td class="pe-4">
                        {!! ( $p->description_short ?? false ) ? e( $p->description_short ) : e( $p->description ?? "" ) !!}
                    </td>
                    <td class="text-end pe-4" data-order="{{ $p->neighbor_as }}">
                        {!! ViewHelper::asNumber( $p->neighbor_as, false ) !!}
                    </td>
                    <td>
                        <a href="{{ route('lg::route-table', [ 'handle' => $lg->router()->handle, 'table' => $p->table ]) }}">
                            {{ $p->table }}
                        </a>
                    </td>
                    @if( isset($p->import_limit) and isset( $p->route_limit_at ) and $p->import_limit )
                        <td class="text-end pe-4" data-order="{{ $p->import_limit }}">
                            <span
                                @if( ( (float)$p->route_limit_at / $p->import_limit ) >= .9 )
                                    class="badge text-bg-danger"
                                @elseif( ( (float)$p->route_limit_at / $p->import_limit ) >= .8 )
                                    class="badge text-bg-warning"
                                @endif
                            >
                                {{ $p->route_limit_at }}/{{ $p->import_limit }}
                            </span>
                    @else
                        <td class="text-end pe-4">
                    @endif
                    </td>
                    <td class="text-end pe-4" data-order="{{ $p->state !== 'up' ? "-1" : $p->routes->imported }}">
                        @if( $p->state !== 'up' )
                            <span class="badge text-bg-warning">{{ $p->bgp_state }}</span>
                        @else
                            @if( is_int( $p->routes->imported ) && is_int( $content->api->max_routes ) && $p->routes->imported < $content->api->max_routes )
                                <a href="{{ route('lg::route-protocol', [ 'protocol' => $name, 'handle' => $lg->router()->handle ] ) }}">
                            @endif
                            {{ $p->routes->imported }}
                            @if( is_int( $p->routes->imported ) && is_int( $content->api->max_routes ) && $p->routes->imported < $content->api->max_routes )
                                </a>
                            @endif
                        @endif
                    </td>
                    <td class="text-end pe-4" data-order="{{ $p->state === 'up' ? $p->routes->exported : -1 }}">
                        @if( $p->state === 'up' )
                            @if( is_int( $p->routes->exported ) && is_int( $content->api->max_routes ) && $p->routes->exported < $content->api->max_routes )
                                <a href="{{ route('lg::route-export', [ 'protocol' => $name, 'handle' => $lg->router()->handle ] ) }}">
                            @endif
                            {{ $p->routes->exported }}
                            @if( is_int( $p->routes->exported ) && is_int( $content->api->max_routes ) && $p->routes->exported < $content->api->max_routes )
                                </a>
                            @endif
                        @endif
                    </td>
                    <td class="text-reset">
                        <a class="btn btn-white btn-sm" style="font-size: 14px;" id="protocol_details-{!! ViewHelper::attr( $name ) !!}"
                            data-protocol="{!! ViewHelper::attr( $name ) !!}" title="{!! ViewHelper::attr( $p->description ) ?? "" !!}">
                            Details
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

<div class="modal fade" id="protocol-info-modal" role="dialog">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="myModalLabel">
                Protocol Details for <code><span id="title_p_name"></span></code>
            </h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <pre>
<span id="p_name"></span>    <span id="p_bird_protocol"></span>    <span id="p_table"></span> <span id="p_state"></span>     <span id="p_state_changed"></span>  <span id="p_connection"></span>
  Description:    <span id="p_description"></span>
  Preference:     <span id="p_preference"></span>
  Input filter:   <span id="p_input_filter"></span>
  Output filter:  <span id="p_output_filter"></span><span id="p_o_import_limit">
  Import limit:   <span id="p_import_limit"></span>
    Action:       <span id="p_limit_action"></span></span>
  Routes:         <span id="p_routes_imported"></span> imported, <span id="p_routes_exported"></span> exported, <span id="p_routes_preferred"></span> preferred
  Route change stats:     received   rejected   filtered    ignored   accepted
    Import updates:     <span id="p_import_updates_received"></span> <span id="p_import_updates_rejected"></span> <span id="p_import_updates_filtered"></span> <span id="p_import_updates_ignored"></span> <span id="p_import_updates_accepted"></span>
    Import withdraws:   <span id="p_import_withdraws_received"></span> <span id="p_import_withdraws_rejected"></span>        --- <span id="p_import_withdraws_ignored"></span> <span id="p_import_withdraws_accepted"></span>
    Export updates:     <span id="p_export_updates_received"></span> <span id="p_export_updates_rejected"></span> <span id="p_export_updates_filtered"></span>        --- <span id="p_export_updates_accepted"></span>
    Export withdraws:   <span id="p_export_withdraws_received"></span>        ---        ---        --- <span id="p_export_withdraws_accepted"></span>
  BGP state:          <span id="p_bgp_state"></span>
    Neighbor address: <span id="p_neighbor_address"></span>
    Neighbor AS:      <span id="p_neighbor_as"></span>
    Neighbor ID:      <span id="p_neighbor_id"></span>
    Neighbor caps:    <span id="p_neighbor_capabilities"></span>
    Session:          <span id="p_bgp_session"></span>
    Source address:   <span id="p_source_address"></span><span id="p_o_route_limit_at">
    Route limit:      <span id="p_route_limit_at"></span>/<span id="p_import_limit2"></span></span>
    Hold timer:       <span id="p_hold_timer"></span>
    Keepalive timer:  <span id="p_keepalive"></span>
</pre>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
    </div>
  </div>
</div>

@endsection

@section( 'scripts' )
    @parent

    @include( 'layouts/page-script', [
        'script' => 'lg/bgp-summary',
        'data'   => $content->protocols,
    ] )

@endsection

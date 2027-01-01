@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Switches
    /
    Port Report for {{ $s->name }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <!-- Single button -->
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $s->name }} <span class="caret"></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end scrollable-dropdown">
                @foreach( $switches as $switch )
                    <a class="dropdown-item {{ $s->id === $switch[ 'id' ] ? 'active' : '' }}" href="{{ route( "switch@port-report", [ "switch" => $switch[ 'id' ] ] ) }}">{{ $switch[ 'name' ] }}</a>
                @endforeach
            </div>
        </div>
        <a class="btn btn-white" href="{{ route ('switch@list' ) }}" title="list">
            <span class="fa fa-table-list"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            <table id="list-port" class="collapse table table-striped table-bordered" width="100%">
                <thead class="table-light">
                    <tr>
                        <th>
                            ID
                        </th>
                        <th>
                            Port Name
                        </th>
                        <th>
                            Type
                        </th>
                        <th>
                            Speed/Duplex
                        </th>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $ports as $port )
                        <tr>
                            <td>
                                {{ $port[ "id" ] }}
                            </td>
                            <td>
                                {{ $port[ "name" ] }}
                            </td>
                            <td>
                                {{ \IXP\Models\SwitchPort::$TYPES[ $port[ "porttype" ] ] }}
                            </td>
                            @if( isset( $port[ "speed" ] ) )
                                <td data-order="{{ $port[ "speed" ] }}">
                                    {{ $port[ "speed" ] }}/{{ $port[ "duplex" ] }}
                                </td>
                                <td>
                                    {{ $port[ "custname" ] }}
                                </td>
                            @else
                                <td data-order="0"></td>
                                <td></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $( document ).ready( function() {

            $('#list-port').show();

            $('#list-port').dataTable({
                responsive : true,
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                "columnDefs": [
                    { "targets": [ 0 ], "visible": false },
                    { "orderData": [ 0 ],    "targets": 1 },
                ],
                "order": [[ 0, "asc" ]],

                "iDisplayLength": 100,
                "aoColumns": [
                    { "sWidth": "50px" },
                    { "sWidth": "150px" },
                    { "sWidth": "100px" },
                    { "sWidth": "100px" },
                    { "sWidth": "100px" }
                ],
            }).show();

        });
    </script>
@endsection

@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ $feParams->pagetitle }} / Private VLAN Details
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            @if( $data[ 'params'][ 'infra' ] )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <div class=" me-auto">
                                Only showing
                                VLANs for: <b>{{ $data[ 'params'][ 'infra' ]->name }}</b>.
                            </div>
                            <a href="{{ route( $feParams->route_prefix . '@list' ) }}" class='btn btn-sm btn-info'>
                                Show All VLANs
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <table id="table-list" class="table collapse table-striped w-100">
                <thead class="table-light">
                    <tr>
                        <th>
                            VLAN Name
                        </th>
                        <th>
                            Tag
                        </th>
                        <th>
                            Infrastructure
                        </th>
                        <th>
                            Members
                        </th>
                        <th>
                            Facilities
                        </th>
                        <th>
                            Switches
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $data[ 'rows' ] as $idx => $row )
                        <tr>
                            <td>
                                {{ $row[ 'name' ] }}
                            </td>
                            <td>
                                {{ $row[ 'number' ] }}
                            </td>
                            <td>
                                {{ $row[ 'infrastructure' ]->name }}
                            </td>
                            <td>
                                @foreach( $row->vlanInterfaces as $vli )
                                                                        <a href="{{ route( "customer@overview" , [ 'cust' => $vli->virtualInterface->custid ] ) }}">
                                        {{ $vli->virtualInterface->customer->name }}
                                    </a>
                                    (<a href=" {{ route( 'virtual-interface@edit', [ 'vi' => $vli->virtualinterfaceid ] ) }}">
                                        interface details
                                    </a>)<br />
                                @endforeach
                            </td>
                            <td>
                                @foreach( $row->vlanInterfaces as $vli )
                                    {!! !$vli->virtualInterface->physicalInterfaces->count() ?: e( $vli->virtualInterface->physicalInterfaces[ 0 ]->switchPort->switcher->cabinet->location->name ) !!}<br />
                                @endforeach
                            </td>
                            <td>
                                @foreach( $row->vlanInterfaces as $vli )
                                    {!! !$vli->virtualInterface->physicalInterfaces->count() ?: e( $vli->virtualInterface->physicalInterfaces[ 0 ]->switchPort->switcher->name ) !!}<br />
                                @endforeach
                            </td>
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
            $('#table-list').dataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: true,
                ordering: false,
                searching: false,
                paging:   false,
                info:   false,
            } ).show();
        });
    </script>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    SflowReceiver / List
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        You can create sflow receivers via the {{ config( 'ixp_fe.lang.customer.many' ) }} virtual interface edit page.
                    </div>
                </div>
            </div>

            {!! AlertContainer::html() !!}
            <table id='table-sflr' class="table table-striped table-responsive-ixp-with-header collapse w-100">
                <thead class="table-light">
                    <tr>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            Source Switch
                        </th>
                        <th>
                            Destination IP
                        </th>
                        <th>
                            Destination Port
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $listSr as $sflr )
                        <tr>
                            <td>
                                <a href="{{ route( "customer@overview" , [ 'cust' => $sflr->virtualInterface->custid ] ) }}">
                                    {{ $sflr->virtualInterface->customer->name }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route( 'virtual-interface@edit', [ 'vi' => $sflr->virtual_interface_id ] ) }}">
                                    @if( count( $pis = $sflr->virtualInterface->physicalInterfaces ) )
                                        {{ $pis[ 0 ]->switchPort?->switcher?->name }}
                                    @endif
                                </a>
                            </td>
                            <td>
                                {{ $sflr->dst_ip }}
                            </td>
                            <td>
                                {{ $sflr->dst_port }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" href="{{ route( 'sflow-receiver@edit' , [ 'sflr' => $sflr->id ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>

                                    <a class="btn btn-white btn-delete-sflr btn-delete" href="{{ route( 'sflow-receiver@delete', [ 'sflr' => $sflr->id ] ) }}" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'interfaces/virtual/js/interface' )

    <script type="module">
        $(document).ready(function() {
            /**
             * on click event to delete a sflow receiver
             */
            $( ".btn-delete" ).click( function(e) {
                e.preventDefault();
                deletePopup( $( this ), 'sflr' );
            });
        });
    </script>
@endsection
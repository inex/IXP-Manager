@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    VLAN Interfaces / List
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <table id='table-vli' class="table table-striped table-responsive-ixp-with-header collapse w-100">
                <thead class="table-light">
                    <tr>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            VLAN Name
                        </th>
                        <th>
                            Route Server
                        </th>
                        <th>
                            IPv4
                        </th>
                        <th>
                            IPv6
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $vlis as $vli )
                                                <tr>
                            <td>
                                <a href="{{ route( "customer@overview" , [ 'cust' => $vli->virtualInterface->custid ] ) }}">
                                    {{ $vli->virtualInterface->customer->name }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route( 'vlan@view', [ "id" => $vli->vlanid ] ) }}">
                                    {{ $vli->vlan->name }}
                                </a>
                            </td>
                            <td>
                              <i class="fa {{ $vli->rsclient ? 'fa-check' : 'fa-cross' }}"></i>
                            </td>
                            <td>
                                {{ $vli->ipv4address->address ?? '' }}
                            </td>
                            <td>
                                {{ $vli->ipv6address->address ?? '' }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" href="{{ route( 'virtual-interface@edit' , [ 'vi' => $vli->virtualinterfaceid ] ) }}" title="Virtual Interface">
                                        <i class="fa fa-filter"></i>
                                    </a>
                                    <a class="btn btn-white" href="{{ route( 'vlan-interface@view' , [ 'vli' => $vli->id ] ) }}" title="Preview">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a class="btn btn-white"  href="{{ route( 'vlan-interface@edit' , [ 'vli' => $vli->id ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <a class="btn btn-white btn-delete" href="{{ route( 'vlan-interface@delete', [ 'vli' =>  $vli->id ] ) }}" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                <tbody>
            </table>
        </div>

    </div>
@endsection

@section( 'scripts' )
    @include( 'interfaces/virtual/js/interface' )

    <script type="module">
        $(document).ready(function() {
            /**
             * on click event to delete a VLAN Interface
             */
            $( ".btn-delete" ).click( function(e) {
                e.preventDefault();
                deletePopup( $( this ), 'vli');
            });
        });
    </script>
@endsection
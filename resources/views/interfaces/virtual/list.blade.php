@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Virtual Interfaces / List
@endsection

@section( 'page-header-postamble' )
    <div class=" btn-group btn-group-sm" role="group">
        <button class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-plus"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ route( 'virtual-interface@wizard' ) }}" >
                Add Interface Wizard...
            </a>

            <a class="dropdown-item" href="{{ route( 'virtual-interface@create' ) }}" >
                Add Virtual Interface Object Only...
            </a>
        </ul>
    </div>
@endsection

@section( 'content' )

    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <table id='table-vi' class="collapse table table-striped no-wrap table-responsive-ixp-with-header w-100">
                <thead class="table-light">
                    <tr>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            Facility
                        </th>
                        <th>
                            Switch
                        </th>
                        <th>
                            Port(s)
                        </th>
                        <th>
                            Speed
                        </th>
                        <th>
                            Raw Speed
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $vis as $vi )
                        <tr>
                            <td>
                                <a href="{{ route( "customer@overview" , [ 'cust' => $vi[ 'custid' ] ] ) }}">
                                    {{ $vi[ 'custname' ] }}
                                </a>
                            </td>
                            @if( $vi[ 'nbpi' ] > 0 )
                                <td>
                                    {{ $vi[ 'locationname' ] }}
                                </td>
                                <td>
                                    {{ $vi[ 'switchname' ] }}
                                </td>
                                <td>
                                    @php
                                        $sps = explode( ',', $vi[ 'switchport' ] );
                                        foreach( $sps as $sp ){
                                          echo e( $sp ). '<br/>';
                                        }
                                    @endphp
                                </td>
                                <td>
                                    {{ ViewHelper::scaleBits( ( $vi['rate_limit'] ?: $vi[ 'speed' ] ) * 1000 * 1000, 0 ) }}
                                    @if( $vi['rate_limit'] )
                                        <span class="badge text-bg-info" data-bs-toggle="tooltip" title="Rate Limited">RL</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $vi['rate_limit'] ?: $vi[ 'speed' ] }}
                                </td>
                            @else
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            @endif
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn btn-white" href="{{ route( 'virtual-interface@edit' , [ 'vi' => $vi[ 'id' ] ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>

                                    <a class="btn btn btn-white btn-delete" href="{{ route( 'virtual-interface@delete', [ 'vi' => $vi[ 'id' ] ] ) }}" @if( ViewHelper::resellerMode() && ( $vi[ 'peering' ] || $vi[ 'fanout' ] ) ) data-related="1" @endif @if( $vi[ 'switchport' ] ) data-type="{{ explode( ',', $vi[ 'switchporttype' ] )[0] }}" @endif title="Delete Virtual Interface">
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
             * on click event to delete a Virtual Interface
             */
            $( '.btn-delete' ).click( function( e ){
                e.preventDefault();
                deletePopup( $( this ), 'vi');
            });
        });
    </script>
@endsection
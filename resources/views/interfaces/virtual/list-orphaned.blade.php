@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Virtual Interfaces / Orphaned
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

    <div class="alert alert-info" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center">
                <i class="fa fa-info fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                This report shows any ports allocated to members who are in the following states:
                <ul>
                    <li> Ceased (because their leave date is set). </li>
                    <li> Their status is not set to 'Normal'. </li>
                    <li> They are set as an associate member. </li>
                </ul>
                Ports allocated to members in these states may need to be deprovisioned.
            </div>
        </div>
    </div>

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
                            Reason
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
                            <td>
                                @if( $vi[ 'dateleave' ] )
                                    <span class="badge text-bg-info">Ceased</span>
                                @endif
                                @if( $vi[ 'custstatus' ] !== \IXP\Models\Customer::STATUS_NORMAL )
                                    <span class="badge text-bg-info">Status not normal</span>
                                @endif
                                @if( $vi[ 'custtype' ] === \IXP\Models\Customer::TYPE_ASSOCIATE )
                                    <span class="badge text-bg-info">Associate</span>
                                @endif
                            </td>
                            @if( $vi[ 'nbpi' ] > 0 )
                                <td>
                                    {{ $vi[ 'switchname' ] }}
                                </td>
                                <td>
                                    @php
                                        $sps = explode( ',', $vi[ 'switchport' ] );
                                        foreach( $sps as $sp ){
                                          echo e( $sp ) . '<br/>';
                                        }
                                    @endphp
                                </td>
                                <td data-order="{{ $vi['rate_limit'] ?: $vi[ 'speed' ] }}">
                                    {{ ViewHelper::scaleBits( ( $vi['rate_limit'] ?: $vi[ 'speed' ] ) * 1000 * 1000, 0 ) }}
                                    @if( $vi['rate_limit'] )
                                        <span class="badge text-bg-info" data-bs-toggle="tooltip" title="Rate Limited">RL</span>
                                    @endif
                                </td>
                            @else
                                <td></td>
                                <td></td>
                                <td data-order="0"></td>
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
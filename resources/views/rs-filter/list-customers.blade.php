@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Route Server Filtering :: Customers with Filters
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            @if( $customers->count() )
                <table id='table-list' class="table table-striped table-responsive-ixp-with-header" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th>
                                Customer
                            </th>
                            <th>
                                # Rules in Production
                            </th>
                        </tr>
                    <thead>
                    <tbody>
                        @foreach( $customers as $c )
                                                        <tr>
                                <td>
                                    <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}">
                                        {{ $c->name }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route( 'rs-filter@list', [ 'cust' => $c->id ] ) }}">
                                        {{ $c->prod_rules }}
                                    </a>
                                </td>

                            </tr>
                        @endforeach
                    <tbody>
                </table>
            @else
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                No customer has route server filters configured.
                            </b>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

@endsection

@section( 'scripts' )
    @include( 'rs-filter/js/list' )
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Customer / Unread Notes for You</li>
@endsection

@section( 'page-header-postamble' )
    @if( count( $notes ) )
        <form method="POST" action="{{ route( 'customerNotes@readAll' ) }}">
            {!! csrf_field() !!}
            <button type="submit" class="btn btn-sm btn-white">
                Mark All As Read
            </button>
        </form>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        @if( count( $notes ) )
                            The following customers have new or updated notes that you have not seen.
                        @else
                            There are no notes for any customers that you have not seen.
                        @endif
                    </div>
                </div>
            </div>
            @if( count( $notes ) )
                <table class="table table-striped table-responsive-ixp" id="list-table-notes" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th>
                                Customer
                            </th>
                            <th>
                                Notes Last Created / Updated
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $notes as $n )
                            <tr>
                                <td>
                                    <a href="{{ route( "customer@overview" , [ 'cust' => $n[ 'cid' ], 'tab' => 'notes' ] ) }}" >
                                        {{ $n[ 'cname' ] }}
                                    </a>
                                </td>
                                <td>
                                    {{ $n[ 'latest' ] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $(document).ready( function() {
            $('.table-responsive-ixp').dataTable( {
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
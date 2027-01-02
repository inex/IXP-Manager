@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Login History / {{ $user->username }}@endsection

@section( 'content' )
    <div class="alert alert-info mt-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center">
                <i class="fa fa-question-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                Login history for <b>{{ $user->username }}</b>. <em>Typically logs older than six months are expunged.</em>
            </div>
        </div>
    </div>

    <table id="table-list" class="table collapse table-striped table-responsive-ixp-with-header w-100">
        <thead class="table-light">
            <tr>
                <th>
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                </th>
                <th>
                    IP
                </th>
                <th>
                    Via
                </th>
                <th>
                    At
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach( $histories as $history )
                <tr>
                    <td>
                        {{ $history['cust_name'] }}
                    </td>
                    <td>
                        {{ $history[ "ip" ] }}
                    </td>
                    <td>
                        {{ $history[ "via" ] }}
                    </td>
                    <td>
                        {{ $history[ "at" ] }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection

@section( 'scripts' )
    <script type="module">
        $(document).ready( function() {
            $( '.table-responsive-ixp-with-header' ).show();

            $( '.table-responsive-ixp-with-header' ).DataTable({
                responsive: true,
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                columnDefs: [
                    { responsivePriority: 1, targets: 0 },
                    { responsivePriority: 2, targets: -1 },
                ]
            });
        });

    </script>
@endsection
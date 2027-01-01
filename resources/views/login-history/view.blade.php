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

    <table id="table-list" class="table collapse table-striped w-100" data-ixp-list>
        <thead class="table-light">
            <tr>
                <th>
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                </th>
                <th data-type="ip-address">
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
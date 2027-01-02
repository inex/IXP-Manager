<div class="col-12">
    <h4>Recent Members</h4>
    <div class="mb-4 small">
        Our five most recent members are listed below.

        @if( !$c->typeAssociate() )
            Have you arranged peering with them yet?
        @endif
    </div>

    <table  class="table table-sm table-hover" >
        <thead class="table-light">
            <tr>
                <th>
                    Name
                </th>
                <th class="text-end">
                    AS Number
                </th>
                <th>
                    Date Joined
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach( $recentMembers as $recent )
                <tr>
                    <td>
                        <a href="{{ route( 'customer@detail', [ 'cust' => $recent->id ] ) }}">
                            {{ $recent->name }}
                        </a>
                    </td>
                    <td class="text-end font-monospace">
                        {!! ViewHelper::asNumber( $recent->autsys ) !!}
                    </td>
                    <td>
                        @if( $recent->datejoin )
                            {{ \Carbon\Carbon::parse( $recent->datejoin )->format( 'Y-m-d' ) }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
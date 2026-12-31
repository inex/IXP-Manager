<div class="col-12">
    <h4>Recent Members</h4>
    <div class="mb-4 tw:text-sm">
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
                <th class="tw:text-right">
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
                    <td class="tw:text-right tw:font-mono">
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
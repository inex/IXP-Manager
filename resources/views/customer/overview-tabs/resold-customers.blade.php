<table class="w-100 table table-striped collapse" data-ixp-list="plain">
    <thead class="table-light">
        <tr>
            <th>
                Name
            </th>
            <th>
                AS
            </th>
            @if( $isSuperUser )
                <th>
                    Shortname
                </th>
            @endif
            <th>
                Peering Email
            </th>
            <th>
                NOC 24h Phone
            </th>
            <th>
                Joined
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach( $c->resoldCustomers as $rc )
            @if( $rc->hasLeft() )
                @continue
            @endif
            <tr>
                <td>
                    <a href="{{ route( $isSuperUser ? 'customer@overview' : 'customer@detail', [ 'cust' => $rc->id ] ) }}">
                        {{ $rc->name }}
                    </a>
                </td>
                <td data-order="{{ (int)$rc->autsys }}">
                    {!! ViewHelper::asNumber( $rc->autsys ) !!}
                </td>
                @if( $isSuperUser )
                    <td>
                        <a href="{{ route( "customer@overview", [ 'cust' => $rc->id ] ) }}">
                            {{ $rc->shortname }}
                        </a>
                    </td>
                @endif
                <td>
                    {{ $rc->peeringemail }}
                </td>
                <td>
                    {{ $rc->noc24hphone }}
                </td>
                <td>
                    {{ $rc->datejoin }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
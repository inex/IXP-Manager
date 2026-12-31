{{-- due to how PHP Foil passes data, we reassign this so we can copy and paste normal list code if we want.
see http://www.foilphp.it/docs/DATA/PASS-DATA.html --}}
<tr>
    <td>
        <a href="{{ route( "customer@overview" , [ 'cust' => $row[ 'customerid' ] ] ) }}">
            {{ $row['customer'] }}
        </a>
    </td>
    <td>
        @php
            if( strpos( $row['switchport'], ',' ) !== false ) {
                       $ports = explode( ',', $row['switchport'] );
                       asort( $ports, SORT_NATURAL );

                       foreach( $ports as $port ) {
                           echo "<a href=".route('virtual-interface@edit', [ 'vi' => $row['viid'] ] ).">". e( $row['switchname'] ) . '::' . e( $port )."</a><br/>";
                       }
                   } else {
                       echo "<a href=".route('virtual-interface@edit', [ 'vi' => $row['viid'] ] ).">". e( $row['switchname'] ) . '::' . e( $row[ 'switchport' ] ) ."</a>";
                   }
        @endphp
    </td>
    <td>
        {{ $row['ip4'] }}
    </td>
    <td>
        {{ $row['ip6'] }}
    </td>
    <td>
        <a id="view-l2a-{{ $row[ 'id' ] }}" class="btn-view-l2a" data-object-mac="{{ $row[ 'mac' ] }}" href="#" title="View">
            {{ $row[ 'mac' ] }}
        </a>
    </td>
    <td>
        {{ $row['organisation'] }}
    </td>
    <td>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white" href="{{ route( $feParams->route_prefix . '@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
                <i class="fa fa-eye"></i>
            </a>
        </div>
    </td>
</tr>
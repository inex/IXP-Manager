@if( $cust->dateleave && \Carbon\Carbon::parse( $cust->dateleave )->format( 'Y-m-d' ) !== '0000-00-00' && \Carbon\Carbon::parse( $cust->dateleave )->format( 'Y-m-d' ) !== '-0001-11-30' )
    <span class="badge text-bg-danger">CLOSED</span>
@else
    @if( $cust->statusSuspended() )
        <span class="badge text-bg-warning">SUSPENDED</span>
    @elseif( $cust->statusNormal() || ( $cust->typeAssociate() && $cust->statusNotConnected() ) )
        <span class="badge text-bg-success">NORMAL</span>
    @elseif( $cust->statusNotConnected() )
        <span class="badge text-bg-warning">NOT CONNECTED</span>
    @else
        <span class="text-bg-dark">{*$cconf.mapper[$row.$col]*}</span>
    @endif
@endif
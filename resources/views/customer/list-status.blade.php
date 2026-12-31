@if( $cust->dateleave && \Carbon\Carbon::parse( $cust->dateleave )->format( 'Y-m-d' ) !== '0000-00-00' && \Carbon\Carbon::parse( $cust->dateleave )->format( 'Y-m-d' ) !== '-0001-11-30' )
    <span class="badge badge-danger">CLOSED</span>
@else
    @if( $cust->statusSuspended() )
        <span class="badge badge-warning">SUSPENDED</span>
    @elseif( $cust->statusNormal() || ( $cust->typeAssociate() && $cust->statusNotConnected() ) )
        <span class="badge badge-success">NORMAL</span>
    @elseif( $cust->statusNotConnected() )
        <span class="badge badge-warning">NOT CONNECTED</span>
    @else
        <span class="badge-dark">{*$cconf.mapper[$row.$col]*}</span>
    @endif
@endif
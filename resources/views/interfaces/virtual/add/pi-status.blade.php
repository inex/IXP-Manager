@if( $pi )
    @if( Auth::check() && Auth::getUser()->isSuperUser() )
        <a href="{{ route( 'physical-interface@edit-from-virtual-interface', [ 'pi' => $pi->id, 'vi' => $pi->virtualinterfaceid ] ) }}">
    @endif
        @if( $pi->statusConnected() )
            <span class="badge text-bg-success">CONNECTED</span>
        @elseif( $pi->statusQuarantine() )
            <span class="badge text-bg-warning">IN QUARANTINE</span>
        @elseif( $pi->statusDisabled() )
            <span class="badge text-bg-warning">DISABLED</span>
        @elseif( $pi->statusNotConnected() )
            <span class="badge text-bg-warning">NOT CONNECTED</span>
        @elseif( $pi->statusAwaitingXConnect() )
            <span class="badge text-bg-warning">AWAITING XCONNECT</span>
        @else
            <span class="badge text-bg-dark">UNKNOWN STATE</span>
        @endif
    @if( Auth::check() && Auth::getUser()->isSuperUser() )
        </a>
    @endif
@endif

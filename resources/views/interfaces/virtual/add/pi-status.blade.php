@if( $pi )
    @if( Auth::check() && Auth::getUser()->isSuperUser() )
        <a href="{{ route( 'physical-interface@edit-from-virtual-interface', [ 'pi' => $pi->id, 'vi' => $pi->virtualinterfaceid ] ) }}">
    @endif
        @if( $pi->statusConnected() )
            <span class="badge badge-success">CONNECTED</span>
        @elseif( $pi->statusQuarantine() )
            <span class="badge badge-warning">IN QUARANTINE</span>
        @elseif( $pi->statusDisabled() )
            <span class="badge badge-warning">DISABLED</span>
        @elseif( $pi->statusNotConnected() )
            <span class="badge badge-warning">NOT CONNECTED</span>
        @elseif( $pi->statusAwaitingXConnect() )
            <span class="badge badge-warning">AWAITING XCONNECT</span>
        @else
            <span class="badge badge-inverse">UNKNOWN STATE</span>
        @endif
    @if( Auth::check() && Auth::getUser()->isSuperUser() )
        </a>
    @endif
@endif

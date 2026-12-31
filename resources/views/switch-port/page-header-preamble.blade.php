<div class="btn-group btn-group-sm" role="group">
    @if( isset( $data[ 'params'][ "switch" ] ) )
        @if( $data[ 'params'][ "switch" ] )
            @php
                $s = $data[ 'params'][ "switch" ];
            @endphp
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    @if( request()->is( 'admin/switch-port/op-status/*' ) )
                        Live Port States (via SNMP poll)
                    @elseif( request()->is( 'admin/switch-port/snmp-poll/*' ) )
                        View/Edit Ports (via SNMP poll)
                    @elseif( request()->is( 'admin/switch-port/list' ) )
                        View/Edit Ports (database only)
                    @elseif( request()->is( 'admin/switch-port/list-mau/*' ) )
                        Port MAU Detail (database only)
                    @else
                        Unknown action?
                    @endif
                </button>

                <div class="dropdown-menu dropdown-menu-end">
                    <h6 class="dropdown-header">SNMP Actions</h6>
                    <a class="dropdown-item {{ !request()->is( 'switch-port/op-status/*' ) ?: 'active' }} {{ $s->active ?: 'a-disabled' }}" href="{{ route( "switch-port@list-op-status", [ "switch" => $s->id ] ) }}">
                        Live Port States
                    </a>
                    <a class="dropdown-item {{ !request()->is( 'switch-port/snmp-poll/*' ) ?: 'active' }} {{ $s->active ?: 'a-disabled' }} " href="{{ route( "switch-port@snmp-poll", [ "switch" => $s->id ] ) }}">
                        View / Edit Ports
                    </a>
                    <div class="dropdown-divider"></div>
                    <h6 class="dropdown-header">Database Actions</h6>
                    <a class="dropdown-item {{ !request()->is( 'switch-port/list' ) ?: 'active' }}" href="{{ route( "switch-port@list", [ "switch" => $s->id ] ) }}">
                        View / Edit Ports
                    </a>
                    @if( $s->mauSupported )
                        <a class="dropdown-item {{ !request()->is( 'switch-port/list-mau/*' ) ?: 'active' }}" href="{{ route( "switch-port@list-mau", [ "switch" => $s->id ] ) }}">
                            Port MAU Detail
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! $data[ 'params'][ "switch" ] ? e( $data[ 'params'][ "switches" ][ $data[ 'params'][ "switch" ]->id ][ 'name' ] )  : "All Switches" !!}
            </button>
            <div class="dropdown-menu dropdown-menu-end scrollable-dropdown">
                <a class="dropdown-item {{ $data[ 'params'][ "switch" ] ?: "active" }}" href="{{ route( "switch-port@list" , [ "switch" => 0 ] ) }}">
                    All Switches
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $data[ 'params'][ "switches" ] as $switch )
                    <a class="dropdown-item {{ $data[ 'params'][ "switch" ] && $data[ 'params'][ "switch" ]->id  === $switch[ 'id' ] ? 'active' : '' }}" href="{{ route( $feParams->route_prefix . "@" . $feParams->route_action, [ "switch" => $switch[ 'id' ] ] ) }}">{{ $switch[ 'name' ] }}</a>
                @endforeach
            </div>
        </div>
        <a id="create-switch-port"  class="btn btn-white" href="{{ route($feParams->route_prefix.'@create', $data[ 'params'][ "switch" ] ? [ 'switchid' => $data[ 'params'][ "switch" ] ] : '' ) }}">
            <span class="fa fa-plus"></span>
        </a>
    @endif
</div>
@if( !isset( $feParams->readonly ) || !$feParams->readonly )
    <div class="btn-group btn-group-sm" role="group">
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white"  target="_blank" href="https://docs.ixpmanager.org/latest/usage/switches/">
                Documentation
            </a>
            @if( isset($data[ 'params'][ "activeOnly" ] ) && $data[ 'params'][ "activeOnly" ] )
                <a class="btn btn-white" href="{{ route( $feParams->route_prefix."@list" , [ "activeOnly" => 0 ] ) }}">
                    Show Active &amp; Inactive
                </a>
            @else
                <a class="btn btn-white" href="{{ route( $feParams->route_prefix."@list" , [ "activeOnly" => 1 ] ) }}">
                    Show Active Only
                </a>
            @endif

            <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                List Mode: {{ \IXP\Models\Switcher::$VIEW_MODES[ $data[ 'params']['vtype'] ] }}
            </button>

            <div class="dropdown-menu dropdown-menu-end scrollable-dropdown">
                @foreach( \IXP\Models\Switcher::$VIEW_MODES as $index => $mode )
                    <a class="dropdown-item {{ $data[ 'params']['vtype'] !== $index ?: "active" }}" href="{{ route( "switch@list" , [ "vtype" => $index ] ) }}">{{ $mode }}</a>
                @endforeach
            </div>
        </div>

        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create-by-snmp') }}">
            <span class="fa fa-plus"></span>
        </a>
    </div>
@endif
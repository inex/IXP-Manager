@if( !isset( $feParams->readonly ) || !$feParams->readonly )
    <div class="btn-group btn-group-sm" role="group">
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! isset( $data[ 'params'][ "cs" ] ) ? e( $data[ 'params'][ "css" ][$data[ 'params'][ "cs" ] ][ 'name' ] ) : "All Console Server Ports" !!} <span class="caret"></span>
            </button>

            <div class="dropdown-menu dropdown-menu-end scrollable-dropdown">
                <a class="dropdown-item {{ isset($data[ 'params'][ "cs" ]) ? "" : "active" }}" href="{{ route( "console-server-connection@list" ) }}">
                    All Console Server Ports
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $data[ 'params'][ "css" ] as $css )
                    <a class="dropdown-item {{ isset( $data[ 'params'][ "cs" ] ) && $data[ 'params'][ "cs" ] === $css[ 'id' ] ? 'active' : '' }}" href="{{ route( "console-server-connection@listPort", [ "cs" => $css[ 'id' ] ] ) }}">{{ $css[ 'name' ] }}</a>
                @endforeach
            </div>
        </div>

        <a  class="btn btn-white" href="{{ route($feParams->route_prefix.'@create' , isset( $data[ 'params' ][ "cs" ] ) ? [ "console_server_id" => $data[ 'params' ][ "cs" ] ] : [] ) }}">
            <i class="fa fa-plus"></i>
        </a>
    </div>
@endif
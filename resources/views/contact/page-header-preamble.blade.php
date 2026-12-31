@if( !isset( $feParams->readonly ) || !$feParams->readonly )
    <div class="btn-group btn-group-sm" role="group">
        @if( isset( $feParams->documentation ) && $feParams->documentation )
            <a target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
                Documentation
            </a>
        @endif

        @if( config('contact_group.types.ROLE') )
            <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! e( $data[ 'params'][ "roles" ][ $data[ 'params'][ "role" ] ][ 'name' ] ?? "All Roles" ) // inactive role won't be in roles, so use nullable !!}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item {{ isset( $data[ 'params'][ "role" ]) ?: "active" }}" href="{{ route( $feParams->route_prefix . "@list" ) }}">
                    All Roles
                </a>

                <div class="dropdown-divider"></div>

                @foreach( $data[ 'params'][ "roles" ] as $index => $role )
                    <a class="dropdown-item {{ isset($data[ 'params'][ "role" ]) && (int)$data[ 'params'][ "role" ] === $role[ 'id'] ? 'active' : '' }}" href="{{ route( $feParams->route_prefix . "@list", [ 'role' => $role['id'] ] ) }}">
                        {{ $role[ 'name' ] }}
                    </a>
                @endforeach
            </ul>
        @endif

        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create' ) }}">
            <span class="fa fa-plus"></span>
        </a>
    </div>
@endif
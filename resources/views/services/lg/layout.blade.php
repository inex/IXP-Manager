@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Looking Glass
    @if( $lg )
        <small class="text-muted" style="font-size: 16px;">{{ $lg->router()->name }}</small>
    @endif
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <div class="btn-group btn-group-sm" role="group">
            <a class="btn btn-white" href="{{ url('lg') }}">
                <span class="fa fa-list"></span>
            </a>
            <button class="btn btn-white dropdown-toggle" type="button" id="dropdownMenu1" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                {!! $lg ? e( $lg->router()->name ) : 'Select a router...' !!}
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                @foreach( $routers as $type => $subRouters )
                    <div class="dropdown-divider"></div>
                    <h6 class="dropdown-header">
                        @switch( $type )
                            @case( 'AS112' )
                            {{ 'AS112 Services' }}
                            @break
                            @case( 'RC' )
                            {{ 'Route Collectors' }}
                            @break
                            @case( 'RS' )
                            {{ 'Route Servers' }}
                            @break
                            @default
                            {{ $type }}
                            @break
                        @endswitch
                    </h6>
                    @foreach( $subRouters as $key => $name )
                        <a class="dropdown-item {{ $lg && $key === $lg->router()->handle ? 'active' : '' }}" href="{{ route( 'lg::bgp-sum', [ 'handle' => $key ] ) }}">
                            {{ $name }}
                        </a>
                    @endforeach
                @endforeach
            </div>
        </div>
        @if( $lg )
            <a class="btn btn-white" href="{{ route( 'lg::route-search', [ 'handle' => $lg->router()->handle ] ) }}">
                <span class="fa fa-search"></span>
            </a>
        @endif
        <a class="btn btn-white" href="{{ $lg ? route( 'lg::bgp-sum', [ 'handle' => $lg->router()->handle ] ) : route( 'lg::index' ) }}">
            <span class="fa fa-home"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}
    @if( !Auth::check() )
        <div class="alert alert-light" role="alert">
            <em>This is the public looking glass. Uncached results and additional routers available when logged in.&nbsp;&nbsp;&nbsp;&nbsp;</em>
        </div>
    @endif
    @if( $lg )
        <div class="card mb-4">
            <div class="card-body bg-light d-flex">
                <div class="me-auto">
                    {{ $lg->router()->software() }}
                    {{ $status->status->version }}
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    API: {{ $status->api->version }}

                    @if( isset( $status->status->router_id ) )
                        &nbsp;&nbsp;|&nbsp;&nbsp;
                        Router ID: {{ $status->status->router_id }}
                    @endif
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    Uptime: {{ (new DateTime)->diff( DateTime::createFromFormat( 'Y-m-d\TH:i:sO', $status->status->last_reboot ) )->days }} days.
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    Last Reconfigure: {{ DateTime::createFromFormat( 'Y-m-d\TH:i:sO', $status->status->last_reconfig )->format( 'Y-m-d H:i:s' ) }}

                    @if( isset( $content->api->from_cache ) && $content->api->from_cache )
                        &nbsp;&nbsp;|&nbsp;&nbsp;
                        <span class="badge text-bg-info">
                            Cached data. Maximum age: {{ $content->api->ttl_mins }} mins.
                        </span>
                    @endif

                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    JSON:
                    [<a href="{{ route( "lg-api::status",  [ 'handle' => $lg->router()->handle ] ) }}">status</a>]
                    [<a href="{{ route( "lg-api::bgp-sum", [ 'handle' => $lg->router()->handle ] ) }}">bgp</a>]
                </div>
            </div>
        </div>
    @endif

    {!! AlertContainer::html() !!}

@endsection

@section( 'scripts' )

    <script type="module">
        // http://stackoverflow.com/questions/12449890/reload-content-in-modal-twitter-bootstrap
        $(document).on('hidden.bs.modal', function (e) {
            $(e.target).removeData('bs.modal');
        });
    </script>
@endsection

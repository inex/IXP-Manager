@extends( 'services/lg/layout' )

@section( 'title' )
    <small>BGP Protocol Summary</small>
@endsection

@section( 'content' )
    @parent
    @if( count( $tabRouters ) === 1 )
        @include( 'services/lg/router-tab' )
    @else
        <div class="card mt-4">
            <div class="card-header">
                <ul class="nav nav-tabs">
                    @foreach( $tabRouters as $infra => $router )
                        <li class="nav-item">
                            <a class="nav-link {{ !($infra === array_key_first( $tabRouters ) ) ?: 'active' }}" href="#routers-{{ $loop->iteration }}" data-bs-toggle="tab">
                                {{ $infra }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body">
                @include( 'services/lg/router-tab' )
            </div>
        </div>
    @endif
@endsection

@section( 'scripts' )
    @parent
    @include( 'layouts/page-script', [ 'script' => 'lg/index' ] )
@endsection
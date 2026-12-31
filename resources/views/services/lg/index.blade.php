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
                            <a class="nav-link {{ !($infra === array_key_first( $tabRouters ) ) ?: 'active' }}" href="#{!! ViewHelper::attr( Str::kebab( strtolower( $infra ) ) ) !!}" data-toggle="tab">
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
    <script type="module">
        $(".table-router tbody tr").click(function() {
            window.document.location = $( this ).data( "href");
        });

        $( document ).on( 'mouseenter', '[data-toggle="tab"], [data-toggle="pill"]', function () {
            $( this ).tab( 'show' );
        });
    </script>
@endsection
@use( 'IXP\Models\User' )
<!DOCTYPE html>
<html class="h-100" lang="en">
    <head>
        <!--  IXP MANAGER - template directory: resources/[views|skins] -->

        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta charset="utf-8">

        <title>
            {{ config( 'identity.sitename' ) }}
        </title>

        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="">
        <meta name="author" content="">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @vite( [ 'resources/scss/ixp.scss', 'resources/js/ixp-pack.js' ] )

        <link rel="shortcut icon" type="image/ico" href="{{ asset( file_exists( base_path( 'public/favicon.ico' ) ) ? 'favicon.ico' : 'favicon.ico.dist' ) }}" />

        @yield( 'headers' )
    </head>

    <body class="d-flex flex-column min-vh-100">
        <a class="visually-hidden-focusable btn btn-primary position-absolute m-2 z-3" href="#main-div">Skip to the content</a>

        <header class="sticky-top">
            {{--
                We used to manage these menus with a lot of if / elseif / else clauses. It was a mess.
                Despite the drawbacks of replication, it's easier - by a distance - to maintain standalone
                menu templates per user type:
            --}}
            @php
                $authCheck = Auth::check();
                if( $authCheck ) {
                    $is2faAuthRequiredForSession = Auth::getUser()->is2faAuthRequiredForSession();
                    $privs = Auth::getUser()->privs();
                }
            @endphp

            @if( !$authCheck || Session::exists( '2fa-' . Auth::id() ) )
                @include( 'layouts/menus/public' )
            @elseif( $privs === User::AUTH_CUSTUSER && Auth::getUser()->customer->typeAssociate() )
                @include( 'layouts/menus/associate' )
            @elseif( $privs === User::AUTH_CUSTADMIN )
                @include( 'layouts/menus/custadmin' )
            @elseif( $privs === User::AUTH_CUSTUSER )
                @include( 'layouts/menus/custuser' )
            @elseif( $privs === User::AUTH_SUPERUSER )
                @include( 'layouts/menus/superuser' )
            @endif
        </header>

        <div class="ixp-page">
            @if( $authCheck && $privs === User::AUTH_SUPERUSER && !$is2faAuthRequiredForSession )
                @include( 'layouts/menu' )
                <main id="main-div" class="ixp-main">
            @else
                <main id="main-div" class="ixp-main ixp-main-only">
            @endif
                <div class="ixp-page-header">
                    <h3>
                        @yield( 'page-header-preamble' )
                    </h3>
                    <div class="btn-toolbar">
                        @yield( 'page-header-postamble' )
                    </div>
                </div>

                @yield( 'content' )
            </main>
        </div>

        @include( 'layouts/footer-content' )

        <script>
            const WHOIS_ASN_URL             = "{{ url( 'api/v4/aut-num' ) }}";
            const WHOIS_PREFIX_URL          = "{{ url( 'api/v4/prefix-whois' ) }}";
            const MARKDOWN_URL              = "{{ route( 'utils@markdown' ) }}";
            const DATATABLE_STATE_DURATION  = 0;
        </script>
        
        <script type="module">

            $( document ).ready( function() {
                // Focus on search input when opening dropdown
                $( document ).on('select2:open', () => {
                    document.querySelector( '.select2-search__field' ).focus();
                });

                $( ".chzn-select, .chzn-select-tag, .chzn-select-deselect, .chzn-select-deselect-tag" ).each(function() {
                    const el = $( this );
                    const placeholder = el.data( 'placeholder' );
                    const isTag = el.hasClass( 'chzn-select-tag' ) || el.hasClass( 'chzn-select-deselect-tag' ) || Boolean( el.data( 'tags' ) );
                    const isDeselect = el.hasClass( 'chzn-select-deselect' ) || el.hasClass( 'chzn-select-deselect-tag' ) || Boolean( el.data( 'allow-clear' ) );

                    el.select2({
                        placeholder: placeholder ? placeholder : undefined,
                        allowClear: isDeselect,
                        tags: isTag
                    });
                });

                @if( $authCheck && $privs === User::AUTH_SUPERUSER )
                    let userType = "{!! ViewHelper::js( e( config( 'ixp_fe.lang.customer.one' ) ) ) !!}";
                    $( "#menu-select-customer" ).select2({ placeholder: `Jump to ${userType}...`, allowClear: true }).change( function(){
                        document.location.href = '{{ url( '/admin/customer/overview' ) }}/' + $( "#menu-select-customer" ).val();
                    });
                @endif

                $('[data-bs-toggle="tooltip"]').tooltip();
            });
        </script>

        @yield( 'scripts' )

        {{-- Skin this file to add your own footer content such as Piwik / Google Analytics integration: --}}
        @include( 'layouts/footer-custom' )
    </body>
</html>

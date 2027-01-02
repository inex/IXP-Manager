<nav class="navbar navbar-expand-xl bg-dark ixp-header" data-bs-theme="dark">
<div class="container-fluid">
    @include( 'layouts/ixp-logo-header' )

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <i class="fa fa-ellipsis-v"></i>
    </button>

    @if( ViewHelper::isNotPending2FA( Auth::getUser() ) )

    <!-- Collect the nav links, forms, and other content for toggling -->
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav me-auto">
            <li class="nav-item {{ !request()->is( 'dashboard' ) ?: 'active' }}">
                <a class="nav-link" href="{{ url('') }}">
                    Home
                </a>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'customer/*' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Information
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    <a class="dropdown-item {{ !request()->is( 'customer/details' ) ?: 'active' }}" href="{{ route('customer@details') }}">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Details
                    </a>

                    <a class="dropdown-item {{ !request()->is( 'customer/associates' ) ?: 'active' }}" href="{{ route( "customer@associates" ) }}">
                        Associate {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                    </a>

                    @if( !config( 'ixp_fe.frontend.disabled.docstore' ) && \IXP\Models\DocstoreDirectory::getHierarchyForUserClass( \IXP\Models\User::AUTH_CUSTUSER ) )
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item {{ !request()->is( 'docstore*' ) ?: 'active' }}" href="{{ route('docstore-dir@list' ) }}">
                            Document Store
                        </a>
                    @endif
                </div>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'lg', 'peering-matrix' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Peering
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    @if( !config('ixp_fe.frontend.disabled.lg' ) )
                        <a class="dropdown-item" href="{{ url('lg') }}">
                            Looking Glass
                        </a>
                    @endif

                    @if( ixp_min_auth( config( 'ixp.peering-matrix.min-auth' ) ) && !config( 'ixp_fe.frontend.disabled.peering-matrix', false ) )
                        <a class="dropdown-item {{ !request()->is( 'peering-matrix' ) ?: 'active' }}" href="{{ route('peering-matrix@index') }}">
                            Peering Matrix
                        </a>
                    @endif
                </div>
            </li>

            {{-- STATIC DOCUMENTATION LINKS - SPECIFIC TO INDIVIDUAL IXPS
            Add a skinned file for your IXP to override the sample --}}
            @include( 'layouts/header-documentation' )

            <li class="nav-item dropdown {{ !request()->is( 'statistics/*', 'weather-map/*' ) ?: 'active' }}">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Statistics
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    @if( is_numeric( config( 'grapher.access.ixp' ) ) && config( 'grapher.access.ixp' ) <= Auth::getUser()->privs() )
                        <a class="dropdown-item {{ !request()->is( 'statistics/ixp*' ) ?: 'active' }}" href="{{ route( 'statistics@ixp' ) }}">
                            Overall Peering Graphs
                        </a>
                    @endif

                    @if( is_numeric( config( 'grapher.access.infrastructure' ) ) && config( 'grapher.access.infrastructure' )  <= Auth::getUser()->privs() )
                        <a class="dropdown-item {{ !request()->is( 'statistics/infrastructure*' ) ?: 'active' }}" href="{{ route( 'statistics@infrastructure' ) }}">
                            Infrastructure Graphs
                        </a>
                    @endif

                    @if( is_numeric( config( 'grapher.access.vlan' ) ) && config( 'grapher.access.vlan' ) <= Auth::getUser()->privs() && config( 'grapher.backends.sflow.enabled' ) )
                        <a class="dropdown-item {{ !request()->is( 'statistics/vlan*' ) ?: 'active' }}" href="{{ route( 'statistics@vlan' ) }}">
                            VLAN / Per-Protocol Graphs
                        </a>
                    @endif

                    @if( is_numeric( config( 'grapher.access.location' ) ) && (int)config( 'grapher.access.location' ) === \IXP\Models\User::AUTH_PUBLIC )
                        <a class="dropdown-item {{ !request()->is( 'statistics/location' ) ?: 'active' }}" href="{{ route('statistics@location' ) }}">
                            Facility Graphs
                        </a>
                    @endif

                    @if( is_numeric( config( 'grapher.access.trunk' ) ) && (int)config( 'grapher.access.trunk' ) === \IXP\Models\User::AUTH_PUBLIC )
                        @if( count( config( 'grapher.backends.mrtg.trunks' ) ?? [] ) )
                            <a class="dropdown-item {{ !request()->is( 'statistics/trunk*' ) ?: 'active' }}" href="{{ route('statistics@trunk') }}">
                                Inter-Switch / PoP Graphs
                            </a>
                        @elseif( $cb = \IXP\Models\CoreBundle::active()->first() )
                            <a class="dropdown-item {{ !request()->is( 'statistics/core-bundle' ) ?: 'active' }}" href="{{ route('statistics@core-bundle', $cb->id ) }}">
                                Inter-Switch / PoP Graphs
                            </a>
                        @endif
                    @endif

                    @if( is_numeric( config( 'grapher.access.switch' ) ) && config( 'grapher.access.switch' ) <= Auth::getUser()->privs() )
                        <a class="dropdown-item {{ !request()->is( 'statistics/switch' ) ?: 'active' }}" href="{{ route('statistics@switch') }}">
                            Switch Aggregate Graphs
                        </a>
                    @endif

                    @if( is_array( config( 'ixp_tools.weathermap', false ) ) )
                        <div class="dropdown-divider"></div>

                        @foreach( config( 'ixp_tools.weathermap' ) as $k => $w )
                            <a class="dropdown-item {{ !request()->is( 'weather-map/' . $k ) ?: 'active' }}" href="{{ route( 'weathermap' , [ 'id' => $k ] ) }}">
                                {{ $w['menu'] }}
                            </a>
                        @endforeach
                    @endif
                </div>
            </li>

            <li class="nav-item">
                <a class="nav-link {{ !request()->is( 'public-content/support' ) ?: 'active' }}" href="{{ route( 'public-content', [ 'page' => 'support' ] ) }}">
                    Support
                </a>
            </li>
        </ul>

        <ul class="navbar-nav">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'profile' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    My Account
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <a id="profile" class="dropdown-item {{ !request()->is( 'profile' ) ?: 'active' }}" href="{{ route( 'profile@edit' ) }}">
                        Profile
                    </a>

                    <a id="active-sessions" class="dropdown-item {{ !request()->is( 'active-sessions/list' ) ?: 'active' }}" href="{{ route('active-sessions@list' ) }}">
                        Active Sessions
                    </a>

                    @include( 'layouts/menus/nav/theme' )
                </ul>
            </li>

            <li class="nav-item">
                @if( session()->exists( "switched_user_from" ) )
                    @include( 'layouts/menus/nav/switch-back', [
                            'id' => 'nav-item-switch-user-back',
                            'class' => 'nav-link'
                    ] )
                @else
                    @include( 'layouts/menus/nav/logout', [
                        'id' => 'logout',
                        'class' => 'nav-link'
                    ] )
                @endif
            </li>
        </ul>
    </div>

    @endif

</div>
</nav>
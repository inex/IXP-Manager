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

            <li class="nav-item {{ !request()->is( 'contact/*' ) ?: 'active' }}">
                <a class="nav-link" href="{{ route( 'contact@list' ) }}">
                    Contacts
                </a>
            </li>

            <li class="nav-item {{ !request()->is( 'user/*' ) ?: 'active' }}">
                <a class="nav-link" href="{{ route( 'user@list' ) }}">
                    Users
                </a>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'customer/*' , 'switch/configuration', 'docstore/*' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Information
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    <a class="dropdown-item {{ !request()->is( 'customer/details' ) ?: 'active' }}" href="{{ route('customer@details') }}">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Details
                    </a>

                    <a class="dropdown-item {{ !request()->is( 'customer/associates' ) ?: 'active' }}" href="{{ route( "customer@associates" ) }}">
                        Associate {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                    </a>

                    <a class="dropdown-item {{ !request()->is( 'switch/configuration' ) ?: 'active' }}" href="{{ route('switch@configuration') }}">
                        Switch Configuration
                    </a>

                    @if( !config( 'ixp_fe.frontend.disabled.docstore' ) && \IXP\Models\DocstoreDirectory::getHierarchyForUserClass( \IXP\Models\User::AUTH_CUSTADMIN ) )
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item {{ request()->is( 'docstore*' ) && !request()->is( 'docstorec*' ) ? 'active' : '' }}" href="{{ route('docstore-dir@list' ) }}">
                            Document Store
                        </a>
                    @endif

                    @if( !config( 'ixp_fe.frontend.disabled.docstore_customer' ) && \IXP\Models\DocstoreCustomerFile::getListingForAllDirectories( Auth::getUser()->custid,\IXP\Models\User::AUTH_CUSTADMIN ) )
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item {{ !request()->is( 'docstorec*' ) ?: 'active' }}" href="{{ route('docstore-c-dir@list', [ 'cust' => Auth::getUser()->custid ] ) }}">
                            My Documents
                        </a>
                    @endif
                </div>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'peering-manager' , 'lg', 'peering-matrix' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Peering
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    @if( !config( 'ixp_fe.frontend.disabled.peering-manager', false ) )
                        <a class="dropdown-item {{ !request()->is( 'peering-manager' ) ?: 'active' }}" href="{{ route('peering-manager@index') }}">
                            Peering Manager
                        </a>
                    @endif

                    @if( !config( 'ixp_fe.frontend.disabled.rs-filters', true ) )
                        @if( Auth::getUser()->customer->routeServerClient() )
                            <a class="dropdown-item {{ !request()->is( 'rs-filters/list' ) ?: 'active' }}" href="{{ route('rs-filter@list', [ 'cust' => Auth::getUser()->customer ] ) }}">
                                Route Server Filtering
                            </a>
                        @endif
                    @endif

                    @if( !config('ixp_fe.frontend.disabled.lg' ) )
                        <a class="dropdown-item {{ !request()->is( 'lg'  ) ?: 'active' }}" href="{{ url('lg') }}">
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
                    <a class="dropdown-item {{ !request()->is( 'statistics/member' ) ?: 'active' }}" href="{{ route( 'statistics@member' ) }}">
                        My Statistics
                    </a>

                    @if( config('grapher.backends.sflow.enabled') )
                        <a class="dropdown-item {{ !request()->is( 'statistics/p2p*' ) ?: 'active' }}" href="{{ route( 'statistics@p2p-table' ) }}">
                            My Peer to Peer Traffic
                        </a>
                    @endif

                    <div class="dropdown-divider"></div>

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

                    @if( is_numeric( config( 'grapher.access.location' ) ) && config( 'grapher.access.location' ) <= Auth::getUser()->privs() )
                        <a class="dropdown-item {{ !request()->is( 'statistics/location' ) ?: 'active' }}" href="{{ route('statistics@location' ) }}">
                            Facility Graphs
                        </a>
                    @endif

                    @if( is_numeric( config( 'grapher.access.trunk' ) ) && config( 'grapher.access.trunk' ) <= Auth::getUser()->privs() )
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

                    @if( GrapherHelper::canAccessAllCustomerGraphs() )
                        <div class="dropdown-divider"></div>

                        <a class="dropdown-item {{ !request()->is( 'statistics/members' ) ?: 'active' }}" href="{{ route( 'statistics@members' ) }}">
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Graphs
                        </a>
                    @endif

                    @if( is_array( config( 'ixp_tools.weathermap', false ) ) )
                        <div class="dropdown-divider"></div>

                        @foreach( config( 'ixp_tools.weathermap' ) as $k => $w )
                            <a class="dropdown-item {{ !request()->is( 'weather-map/'. $k ) ?: 'active' }}" href="{{ route( 'weathermap' , [ 'id' => $k ] ) }}">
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
                <a class="nav-link dropdown-toggle {{ !request()->is( 'profile', 'api-key/list' ) ?: 'active' }}" href="#" id="my-account" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    My Account
                </a>
                <ul class="dropdown-menu dropdown-menu-end" id="my-account-dd">
                    <a id="profile" class="dropdown-item {{ !request()->is( 'profile' ) ?: 'active' }}" href="{{ route( 'profile@edit' ) }}">
                        Profile
                    </a>

                    <a class="dropdown-item {{ !request()->is( 'api-key/list' ) ?: 'active' }}" href="{{ route('api-key@list' ) }}">
                        API Keys
                    </a>

                    <a id="active-sessions" class="dropdown-item {{ !request()->is( 'active-sessions/list' ) ?: 'active' }}" href="{{ route('active-sessions@list' ) }}">
                        Active Sessions
                    </a>

                    @php
                        $customers = Auth::getUser()->customers()->active()->notDeleted()->get();
                    @endphp
                    @if( $customers->count() > 1 )
                        <div class="dropdown-divider"></div>

                        <h6 class="dropdown-header">
                            Switch to:
                        </h6>

                        @foreach( $customers as $cust )
                            @include( 'layouts/menus/nav/switch-customer', [ 'cust' => $cust ] )
                        @endforeach
                    @endif

                    @include( 'layouts/menus/nav/theme' )

                    <div class="dropdown-divider"></div>

                    @include( 'layouts/menus/nav/logout', [
                            'id' => 'logout',
                            'class' => 'dropdown-item'
                    ] )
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
                            'id' => false,
                            'class' => 'nav-link'
                    ] )
                @endif
            </li>
        </ul>
    </div>

    @endif

</div>
</nav>
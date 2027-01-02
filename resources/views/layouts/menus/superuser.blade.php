<nav id="navbar-header" class="navbar navbar-expand-xl bg-dark ixp-header" data-bs-theme="dark">
<div class="container-fluid">
    <button class="btn btn-dark d-lg-none" type="button" id="sidebarCollapse" data-bs-toggle="offcanvas" data-bs-target="#side-navbar" aria-controls="side-navbar" aria-label="Menu">
        <i class="fa fa-bars"></i>
    </button>

    @include( 'layouts/ixp-logo-header' )

    <button id="navbar-ixp" class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <i class="fa fa-ellipsis-v"></i>
    </button>

    {{-- hide most things until 2fa complete: --}}
    @if( ViewHelper::isNotPending2FA( Auth::getUser() ) )

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav me-auto">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'customer/details', 'customer/associates', 'switch/configuration' ) ?: 'active' }}" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Information
                </a>
                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    <a class="dropdown-item {{ !request()->is( 'customer/details' ) ?: 'active' }}" href="{{ route('customer@details') }}">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Details
                    </a>
                    <a class="dropdown-item {{ !request()->is(  'customer/associates' ) ?: 'active' }}" href="{{ route( "customer@associates" ) }}">
                        Associate {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                    </a>
                    <a class="dropdown-item {{ !request()->is( 'switch/configuration' ) ?: 'active' }}" href="{{ route('switch@configuration') }}">
                        Switch Configuration
                    </a>
                    @if( !config( 'ixp_fe.frontend.disabled.docstore' ) && \IXP\Models\DocstoreDirectory::getHierarchyForUserClass( \IXP\Models\User::AUTH_SUPERUSER ) )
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
                        <a class="dropdown-item {{ !request()->is( 'lg' ) ?: 'active' }}" href="{{ url('lg') }}">
                            Looking Glass
                        </a>
                    @endif
                    @if( !config( 'ixp_fe.frontend.disabled.peering-matrix', false ) )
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
                    <a class="dropdown-item {{ !request()->is( 'statistics/ixp*') ?: 'active' }}" href="{{ route( 'statistics@ixp' ) }}">
                        Overall Peering Graphs
                    </a>
                    <a class="dropdown-item {{ !request()->is( 'statistics/infrastructure*') ?: 'active' }}" href="{{ route( 'statistics@infrastructure' ) }}">
                        Infrastructure Graphs
                    </a>

                    @if( config( 'grapher.backends.sflow.enabled' ) )
                        <a class="dropdown-item {{ !request()->is( 'statistics/vlan*') ?: 'active' }}" href="{{ route( 'statistics@vlan' ) }}">
                            VLAN / Per-Protocol Graphs
                        </a>
                    @endif

                    <a class="dropdown-item {{ !request()->is( 'statistics/location' ) ?: 'active' }}" href="{{ route('statistics@location' ) }}">
                        Facility Graphs
                    </a>

                    @if( count( config( 'grapher.backends.mrtg.trunks' ) ?? [] ) )
                        <a class="dropdown-item {{ !request()->is( 'statistics/trunk*' ) ?: 'active' }}" href="{{ route('statistics@trunk') }}">
                            Inter-Switch / PoP Graphs
                        </a>
                    @elseif( $cb = \IXP\Models\CoreBundle::active()->first() )
                        <a class="dropdown-item {{ !request()->is( 'statistics/core-bundle' ) ?: 'active' }}" href="{{ route('statistics@core-bundle', $cb->id ) }}">
                            Inter-Switch / PoP Graphs
                        </a>
                    @endif

                    <a class="dropdown-item {{ !request()->is( 'statistics/switch') ?: 'active' }}" href="{{ route('statistics@switch') }}">
                        Switch Aggregate Graphs
                    </a>

                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item {{ !request()->is( 'statistics/members') ?: 'active' }}" href="{{ route( 'statistics@members' ) }}">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Graphs
                    </a>

                    <a class="dropdown-item {{ !request()->is( 'statistics/league-table') ?: 'active' }}" href="{{ route( 'statistics@league-table' ) }}">
                        League Table
                    </a>

                    @if( is_array( config( 'ixp_tools.weathermap', false ) ) )
                        <div class="dropdown-divider"></div>

                        @foreach( config( 'ixp_tools.weathermap' ) as $k => $w )
                            <a class="dropdown-item {{ !request()->is( 'weather-map/'.$k) ?: 'active' }}" href="{{ route( 'weathermap' , [ 'id' => $k ] ) }}">{{ $w['menu'] }}</a>
                        @endforeach
                    @endif
                </div>
            </li>

            <li class="nav-item">
                <a class="nav-link {{ !request()->is( 'public-content/support' ) ?: 'active' }}" href="{{ route( 'public-content', [ 'page' => 'support' ] ) }}">
                    Support
                </a>
            </li>

            @include( 'layouts/staff-links' )

        </ul>

        <form id="div-header-select-customer" class="me-xl-2 my-2 my-xl-0">
            <select id="menu-select-customer" name="id" class="form-select chzn-select-deselect" data-placeholder="Jump to {{ config( 'ixp_fe.lang.customer.one' ) }}..." data-ixp-go="{{ url( 'admin/customer/overview' ) }}/{menu-select-customer}" aria-label="Jump to {{ config( 'ixp_fe.lang.customer.one' ) }}">
                <option></option>
                @foreach( $dd_customer_id_name as $k => $i )
                    <option value="{{ $k }}">{{ $i[ 'name' ] }}</option>
                @endforeach
            </select>
        </form>

        <ul class="navbar-nav">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ !request()->is( 'profile', 'api-key/list', 'admin/customer-note/unread-notes' ) ?: 'active' }}" href="#" id="my-account" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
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

                    @if( !config( 'ixp_fe.frontend.disabled.app-passwords' ) )
                        <div class="dropdown-divider"></div>
    
                        <a class="dropdown-item {{ !request()->is( '*app-password*' ) ?: 'active' }}" href="{{ route('app-password@list' ) }}">
                            App Passwords
                        </a>
                    @endif
                    
                    <div class="dropdown-divider"></div>

                    <a class="dropdown-item {{ !request()->is( 'admin/customer-note/unread-notes' ) ?: 'active' }}" href="{{ route( 'customerNotes@unreadNotes' ) }}">Unread Notes</a>

                    @php
                        $customers = Auth::getUser()->customers()->active()->notDeleted()->get();
                    @endphp
                    @if( $customers->isNotEmpty() )
                        <div class="dropdown-divider"></div>

                        <h6 class="dropdown-header">
                            Switch to:
                        </h6>

                        @foreach( $customers as $cust )
                            @include( 'layouts/menus/nav/switch-customer', [
                                    'cust' => $cust
                            ] )
                        @endforeach
                    @endif

                    @include( 'layouts/menus/nav/theme' )

                    <div class="dropdown-divider"></div>

                    @if( session()->exists( "switched_user_from" ) )
                        @include( 'layouts/menus/nav/switch-back', [
                                'id' => false,
                                'class' => 'dropdown-item'
                        ] )
                    @else
                        @include( 'layouts/menus/nav/logout', [
                                'id' => 'logout',
                                'class' => 'dropdown-item'
                        ] )
                    @endif
                </ul>
            </li>

            <li class="nav-item">
                @if( session()->exists( "switched_user_from" ) )
                    @include( 'layouts/menus/nav/switch-back', [
                        'id' => 'nav-item-switch-user-back',
                        'class' => 'nav-link'
                    ] )
                @endif
            </li>
        </ul>
    </div>

    @endif

</div>
</nav>
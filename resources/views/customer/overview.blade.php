@extends( 'layouts/ixpv4' )

@php
    $user = Auth::getUser();
    $isSuperUser = $user->isSuperUser();
    $logo = $c->logo;
@endphp

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="...">
        <a class="btn btn-white" href="{{ route('statistics@member', [ 'cust' => $c->id ] ) }}">
            Port Graphs
        </a>
        <div class="btn-group btn-group-sm">
            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-cog"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ route( 'diagnostics@customer', [ 'customer' => $c->id ] ) }}">
                    Run diagnostics...
                </a>

                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route( 'virtual-interface@create-wizard-for-cust', [ 'cust' => $c->id ] ) }}">
                    Provision new port...
                </a>

                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route( "irrdb@list", [ "cust" => $c->id, "type" => 'prefix', "protocol" => $c->isIPvXEnabled( 4) ? 4 : 6 ] ) }}">
                    View / Update IRRDB Entries...
                </a>

                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route( 'customer@welcome-email', [ 'cust' => $c->id ] ) }}">
                    Send Welcome Email...
                </a>
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-pencil"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ route( 'customer@edit' , [ 'cust' => $c->id ] ) }}">
                    Edit {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Details
                </a>

                <a class="dropdown-item" href="{{ route( 'customer@billing-registration' , [ 'cust' => $c->id ] ) }}" >
                    @if( ViewHelper::isBilledByReseller( $c ) )
                        Edit Registration Details
                    @else
                        Edit Billing/Registration Details
                    @endif
                </a>

                @if( !config( 'ixp_fe.frontend.disabled.docstore_customer' ) )
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="{{ route( 'docstore-c-dir@list', [ 'cust' => $c->id ] ) }}">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Documents...
                    </a>
                @endif

                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route( 'customer-tag@link-customer', [ 'cust' => $c->id ] ) }}">
                    Manage Tags...
                </a>

                @if( ViewHelper::logoManagementEnabled() )
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="{{ route( 'logo@manage', [ 'id' => $c->id ] ) }}">
                        Manage Logo...
                    </a>
                @endif

                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route( 'customer@delete-recap', [ 'cust' => $c->id ] ) }}">
                  Delete {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}...
                </a>
            </div>
        </div>
        @php
            $keys = array_keys( $customers );

            if( array_search( $c->id, $keys, true ) ===  0 || !array_search( $c->id, $keys, true ) ){
                $cidprev = $c->id;
            } else {
                $cidprev = $keys[ array_search( $c->id, $keys, true ) -1 ];
            }

            if( array_search( $c->id, $keys, true ) ===  count( $keys ) ){
                $cidnext = $c->id;
            } else {
                $cidnext = $keys[ array_search( $c->id, $keys, true ) +1 ] ?? $keys[ array_search( $c->id, $keys, true ) ];
            }
        @endphp

        <a class="btn btn-white" href="{{ route( "customer@overview", [ 'cust' => $cidprev ] ) }}">
            <span class="fa fa-chevron-left"></span>
        </a>

        <a class="btn btn-white" href="{{ route( "customer@overview", [ 'cust' => $c->id ] ) }}">
            <span class="fa fa-arrows-rotate"></span>
        </a>

        <a class="btn btn-white" href="{{ route( "customer@overview", [ 'cust' => $cidnext ] ) }}">
            <span class="fa fa-chevron-right"></span>
        </a>
        @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\Customer::class, 'logSubject') )
            <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'Customer' , 'model_id' => $c->id ] ) }}">
                View logs
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}
    <div class="tw:bg-white shadow-sm tw:p-6">
        <div class="row">
            <div class="{{ ViewHelper::logoManagementEnabled() && $logo  ? "col-md-9 col-lg-7" : "col-12" }}">
                <h3>
                    {{ $c->getFormattedName() }}
                    <span class="tw:text-sm">
                        @include( 'customer/cust-type', [ 'cust' => $c ] )
                    </span>
                </h3>

                <p class="tw:mt-2">
                    @if( $c->corpwww )
                        <a href="{!! ViewHelper::attr( $c->corpwww ) !!}" target="_blank">
                            {{ ViewHelper::nakedUrl( $c->corpwww ) }}
                        </a>
                        <span class="tw:text-gray-600">
                            -
                        </span>
                    @endif

                    <span class="tw:text-gray-600">
                         joined {{ \Carbon\Carbon::parse( $c->datejoin )->format('Y') }}
                        @if( $r = $c->resellerObject )
                           - resold via <a href="{{ route( "customer@overview" , [ 'cust' => $r->id ] ) }}">{{ $r->abbreviatedName }}</a>
                        @endif
                    </span>
                </p>

                <p class="tw:mt-6">
                    @if( !$c->typeAssociate() )
                        @if( $c->in_manrs )
                            <a href="https://www.manrs.org/" target="_blank" class="tw:hover:no-underline">
                                <span class="tw:inline-block tw:border-1 tw:border-green-500 tw:rounded-full tw:text-green-500 tw:font-semibold tw:uppercase tw:text-xs tw:px-3 tw:py-1 tw:mr-3">
                                    MANRS
                                </span>
                            </a>
                        @endif
                    @endif

                    @if( $c->tags->isNotEmpty() )
                        @foreach( $c->tags as $tag )
                            <span class="badge text-bg-secondary">
                                {{ $tag->display_as }}
                            </span>
                        @endforeach

                        <a class="btn btn-white btn-sm tw:rounded-full tw:text-xs" href="{{ route( 'customer-tag@link-customer', [ 'cust' => $c->id ] ) }}">
                            Edit tags...
                        </a>
                    @elseif( \IXP\Models\CustomerTag::all()->count() )
                        <a class="btn btn-white btn-sm tw:rounded-full tw:border-gray-500 tw:text-gray-500 tw:text-xs" href="{{ route( 'customer-tag@link-customer', [ 'cust' => $c->id ] ) }}">
                            Add tags...
                        </a>
                    @endif
                </p>
            </div>

            @if( ViewHelper::logoManagementEnabled() && $logo )
                <div class="col-md-3 col-lg-5 col-12 tw:mt-6 tw:md:mt-0 tw:text-center align-self-center">
                    <img class="img-fluid tw:lg:inline-block tw:align-middle" src="{{ url( 'logos/' . $logo->shardedPath() ) }}">
                </div>
            @endif
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link {{ ( !$tab || $tab === 'overview' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#overview">
                        Overview
                    </a>
                </li>
                <li role="details" class="nav-item" >
                    <a class="nav-link {{ ( $tab === 'details' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#details">
                        Details
                    </a>
                </li>

                @if( ViewHelper::resellerMode() && $c->isReseller )
                    <li role="resold-customers" class="nav-item">
                        <a class="nav-link {{ ( $tab === 'resold-customers' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#resold-customers" data-bs-toggle="tab">
                            Resold {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                        </a>
                    </li>
                @endif

                @if( !$c->typeAssociate() && count( $c->virtualInterfaces ) )
                    <li role="ports" class="nav-item ">
                        <a class="nav-link {{ ( $tab === 'ports' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#ports">
                            Ports
                        </a>
                    </li>

                    @if( $c->hasPrivateVLANs() )
                        <li role="private-vlans" class="nav-item ">
                            <a class="nav-link {{ ( $tab === 'private-vlans' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#private-vlans">
                                Private VLANs
                            </a>
                        </li>
                    @endif
                @endif

                <li role="users" class="nav-item ">
                    <a class="nav-link {{ ( $tab === 'users' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#users">
                        Users
                    </a>
                </li>

                <li role="contacts" class="nav-item ">
                    <a class="nav-link {{ ( $tab === 'contacts' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#contacts">
                        Contacts
                    </a>
                </li>

                <li role="logins" class="nav-item">
                    <a class="nav-link {{ ( $tab === 'logins' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#logins">
                        Logins
                    </a>
                </li>

                <li role="notes" class="nav-item ">
                    <a class="nav-link {{ ( $tab === 'notes' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#notes" id="tab-notes">
                        Notes
                        @if( $notesInfo[ "unreadNotes"] > 0 )
                            <span id="notes-unread-indicator" class="badge text-bg-success">{{ $notesInfo[ "unreadNotes"] }}</span>
                        @endif
                    </a>
                </li>

                <li role="cross-connects" class="nav-item ">
                    <a class="nav-link {{ ( $tab === 'cross-connects' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#cross-connects">
                        Cross Connects
                    </a>
                </li>

                <li role="peers" class="nav-item">
                    <a class="nav-link peers-tab {{ ( $tab === 'peers' ) ? ' active ' : '' }}" data-bs-toggle="tab" href="#peers">
                        Peers
                    </a>
                </li>

                @if( !config( 'ixp_fe.frontend.disabled.console-server-connection' ) && $c->consoleServerConnections->count() )
                    <li role="console-server-connections" class="nav-item ">
                        <a class="nav-link {{ ( $tab === 'console-server-connections' ) ? 'active' : '' }}" data-bs-toggle="tab" href="#console-server-connections">
                            OOB Access
                        </a>
                    </li>
                @endif

                @if( !config( 'ixp_fe.frontend.disabled.docstore_customer' ) )
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route( 'docstore-c-dir@list', [ 'cust' => $c->id ] ) }}">
                            Documents &raquo;
                        </a>
                    </li>
                @endif

                @if( !$c->typeAssociate() && !$c->hasLeft() )
                    @if( $c->routeServerClient() )

                        @if( !config( 'ixp_fe.frontend.disabled.filtered-prefixes' ) )
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route( "filtered-prefixes@list", [ 'cust' =>  $c->id ] ) }}">
                                    Filtered Prefixes &raquo;
                                </a>
                            </li>
                        @elseif( $c->irrdbFiltered() )
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route( "irrdb@list", [ "cust" => $c->id, "type" => 'prefix', "protocol" => $c->isIPvXEnabled( 4) ? 4 : 6 ] ) }}">
                                    IRRDB Entries &raquo;
                                </a>
                            </li>
                        @endif
                    @endif

                    @if( config('grapher.backends.sflow.enabled') )
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route( "statistics@p2p-table", [ 'custid' => $c->id ] ) }}">
                              P2P &raquo;
                            </a>
                        </li>
                    @endif
                @endif
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content">
                <div id="overview" class="tab-pane fade {{ ( !$tab || $tab === 'overview' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/overview' )
                </div>

                <div id="details" class="tab-pane fade {{ ( $tab === 'details' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/details' )
                </div>

                @if( ViewHelper::resellerMode() && $c->isReseller )
                    <div id="resold-customers" class="tab-pane fade {{ ( $tab === 'resold-customers' ) ? ' active show ' : '' }}">
                        @include( 'customer/overview-tabs/resold-customers', [ 'isSuperUser' => $isSuperUser ] )
                    </div>
                @endif

                @if( !$c->typeAssociate() )
                    <div id="ports" class="tab-pane fade {{ ( $tab === 'ports' ) ? ' active show ' : '' }} ">
                        @if( ViewHelper::resellerMode() && $c->isReseller )
                            @include( 'customer/overview-tabs/reseller-ports', [ 'isSuperUser' => $isSuperUser ] )
                        @else
                            @include( 'customer/overview-tabs/ports', [ 'isSuperUser' => $isSuperUser ] )
                        @endif
                    </div>

                    @if( $c->hasPrivateVLANs() )
                        <div id="private-vlans" class="tab-pane fade {{ ( $tab === 'private-vlans' ) ? ' active show ' : '' }} ">
                            @include( 'customer/overview-tabs/private-vlans' )
                        </div>
                    @endif
                @endif

                <div id="users" class="tab-pane fade {{ ( $tab === 'users' ) ? ' active show ' : '' }} ">
                    @include( 'customer/overview-tabs/users', [ 'isSuperUser' => $isSuperUser ] )
                </div>

                <div id="contacts" class="tab-pane fade {{ ( $tab === 'contacts' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/contacts' )
                </div>

                <div id="logins" class="tab-pane fade {{ ( $tab === 'logins' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/logins' )
                </div>

                <div id="notes" class="tab-pane fade {{ ( $tab === 'notes' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/notes', [ 'isSuperUser' => $isSuperUser, 'user' => $user ] )
                </div>

                <div id="cross-connects" class="tab-pane fade {{ ( $tab === 'cross-connects' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/cross-connects', [ 'isSuperUser' => $isSuperUser ] )
                </div>

                <div id="peers" class="tab-pane peers-tab fade {{ ( $tab === 'peers' ) ? ' active show ' : '' }}">
                    <p class="tw:text-center">
                        <br/>
                        <b>Data loading please wait...</b>
                    </p>
                </div>

                <div id="console-server-connections" class="tab-pane fade {{ ( $tab === 'console-server-connections' ) ? ' active show ' : '' }}">
                    @include( 'customer/overview-tabs/console-server-connections' )
                </div>
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'customer/js/overview/users' )
    @include( 'customer/js/overview/contacts' )
    @include( 'customer/js/overview/notes', [ 'isSuperUser' => $isSuperUser ] )

    <script type="module">
        $(document).ready( function() {
            $('.table-responsive-ixp').dataTable( {
                responsive: true,
                ordering: false,
                searching: false,
                paging:   false,
                info:   false,
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
            } ).show();
            
            $('.table-responsive-ixp-action').dataTable( {
                responsive: true,
                ordering: false,
                searching: false,
                paging:   false,
                info:   false,
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                columnDefs: [
                    { responsivePriority: 1, targets: 0 },
                    { responsivePriority: 2, targets: -1 }
                ],
            } ).show();

            $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust()
                    .responsive.recalc();
            })

            // Loads peers with ajax
            let url = "{!! route( 'customer@load-peers', [ 'cust' => $c->id ] ) !!}";

            $.ajax( url , {
                type: 'get'
            })
            .done( function( data ) {
                if( data.success ){
                    // load th frag in the view
                    $('#peers').html( data.htmlFrag );
                }
            })
            .fail( function() {
                console.error( "Error running ajax query for " + url );
            })
        });
    </script>
@endsection

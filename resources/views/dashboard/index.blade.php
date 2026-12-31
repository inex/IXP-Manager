@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
  Your {{ config('identity.sitename' ) }} Dashboard
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}

            @includeIf( 'dashboard/dashboard-info' )

            @if( !$c->typeAssociate() )
                <div class="card mt-4">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li class="nav-item">
                                <a class="nav-link {{ ( !$tab || $tab === 'overview' || $tab === 'index' ) ? 'active' : '' }}" data-toggle="tab" href="#overview">
                                  Overview
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ ( $tab === 'details' ) ? 'active' : '' }}" data-toggle="tab" href="#details">
                                  Details
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ ( $tab === 'ports' ) ? 'active' : '' }}" data-toggle="tab" href="#ports" data-toggle="tab">
                                  Ports
                                </a>
                            </li>

                            @if( ViewHelper::resellerMode() && $c->isReseller )
                                <li class="nav-item">
                                    <a class="nav-link {{ ( $tab === 'resold-customers' ) ? 'active' : '' }}" data-toggle="tab" href="#resold-customers" data-toggle="tab">
                                      Resold Customers
                                    </a>
                                </li>
                            @endif

                            @if( $notes->count() )
                                <li class="nav-item">
                                    <a class="nav-link {{ ( $tab === 'notes' ) ? 'active' : '' }}" data-toggle="tab" href="#notes" id="tab-notes" data-toggle="tab">
                                        Notes
                                        @if( $notesInfo[ "unreadNotes"] > 0 )
                                          <span id="notes-unread-indicator" class="badge badge-success">{{ $notesInfo[ "unreadNotes"] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endif

                            <li class="nav-item">
                                <a class="nav-link {{ ( $tab === 'cross-connects' ) ? 'active' : '' }}" data-toggle="tab" href="#cross-connects" data-toggle="tab">
                                  Cross Connects
                                </a>
                            </li>

                            @if( !$c->typeAssociate() && !$c->hasLeft() )
                                @if( $c->routeServerClient() )

                                    @if( !config( 'ixp_fe.frontend.disabled.filtered-prefixes' ) )
                                        <li class="nav-item" onclick="window.location.href = '{{ route( "filtered-prefixes@list", [ 'cust' =>  $c->id ] ) }}'">
                                          <a class="nav-link" data-toggle="tab"  href="">
                                            Filtered Prefixes &raquo;
                                          </a>
                                        </li>
                                    @elseif( $c->irrdbFiltered() )
                                        <li class="nav-item" onclick="window.location.href = '{{ route( "irrdb@list", [ "cust" => $c->id, "type" => 'prefix', "protocol" => $c->isIPvXEnabled( 4 ) ? 4 : 6 ] ) }}'">
                                          <a class="nav-link" data-toggle="tab"  href="">
                                            IRRDB Entries &raquo;
                                          </a>
                                        </li>
                                    @endif
                                @endif

                            @endif

                            @if( !config( 'ixp_fe.frontend.disabled.peering-manager' ) )
                                <li class="nav-item">
                                    <a class="nav-link" id="peering-manager-a" href="{{ route('peering-manager@index') }}">
                                      Peering Manager &raquo;
                                    </a>
                                </li>
                            @endif

                            <li class="nav-item">
                                <a class="nav-link" href="{{ route( "statistics@member") }}">
                                    Statistics &raquo;
                                </a>
                            </li>

                            @if( config( 'grapher.backends.sflow.enabled' ) )
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route( "statistics@p2p-table" ) }}">
                                        Peer to Peer Traffic &raquo;
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <div class="card-body">
                        <div class="tab-content">
                            <div id="overview" class="tab-pane fade {{ ( !$tab || $tab === 'overview' || $tab === 'index' ) ? ' show active ' : '' }}">
                                @include( 'dashboard/dashboard-tabs/overview' )
                            </div>

                            <div id="details" class="tab-pane fade {{ ( $tab === 'details' ) ? ' show active ' : '' }}">
                                @include( 'dashboard/dashboard-tabs/details' )
                            </div>

                            <div id="ports" class="tab-pane fade {{ ( $tab === 'ports' ) ? ' show active ' : '' }}">
                                @if( ViewHelper::resellerMode() && $c->isReseller )
                                    @include( 'customer/overview-tabs/reseller-ports', [ 'isSuperUser' => $isSuperUser ] )
                                @else
                                    @include( 'customer/overview-tabs/ports', [ 'isSuperUser' => $isSuperUser ] )
                                @endif
                            </div>

                            @if( ViewHelper::resellerMode() && $c->isReseller )
                                <div id="resold-customers" class="tab-pane fade {{ ( $tab === 'resold-customers' ) ? ' show active ' : '' }}">
                                    @include( 'customer/overview-tabs/resold-customers', [ 'isSuperUser' => $isSuperUser ] )
                                </div>
                            @endif

                            @if( $notes )
                                <div id="notes" class="tab-pane fade {{ ( $tab === 'notes' ) ? ' show active ' : '' }} ">
                                    @include( 'customer/overview-tabs/notes', [ 'isSuperUser' => $isSuperUser ] )
                                </div>
                            @endif

                            <div id="cross-connects" class="tab-pane fade {{ ( $tab === 'cross-connects' ) ? ' show active ' : '' }}">
                                @include( 'customer/overview-tabs/cross-connects', [ 'isSuperUser' => $isSuperUser ] )
                            </div>
                        </div>
                    </div>
                </div>
            @else
                @include( 'dashboard/dashboard-tabs/associate' )
            @endif
        </div>
    </div>

@endsection

@section( 'scripts' )
@include( 'customer/js/overview/notes', [ 'isSuperUser' => $isSuperUser ] )
  <script type="module">
      $('.table-responsive-ixp').dataTable( {
          stateSave: true,
          stateDuration : DATATABLE_STATE_DURATION,
          responsive: true,
          ordering: false,
          searching: false,
          paging:   false,
          info:   false,
      } ).show();

      $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
          $($.fn.dataTable.tables(true)).DataTable()
              .columns.adjust()
              .responsive.recalc();
      });

      @if( Auth::getUser()->isCustUser() )
      $( document ).ready(function() {
          $( "#details input" ).attr( "disabled", "disabled" );
          $( "#details select" ).attr( "disabled", "disabled" )
      });
      @endif
  </script>
@endsection

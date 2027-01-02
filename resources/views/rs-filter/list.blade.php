@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
    $isCustUser = Auth::getUser()->isCustUser();
@endphp

@section( 'page-header-preamble' )
    Route Server Filtering {!! $isSuperUser ? ' for <a href="' . route( 'customer@overview', $c ) . '">' . e( $c->name ) . '</a>' : '' !!}@endsection

@section( 'page-header-postamble' )
    @if( !$isCustUser )
        <div class="btn-group btn-group-sm" role="group" xmlns="http://www.w3.org/1999/html">
            <a class="btn btn-white" href="{{ route('rs-filter@create', [ "cust" => $c->id ] ) }}">
                <span class="fa fa-plus"></span>
            </a>
        </div>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            @if( $isCustUser )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                As a read-only user, you can only view the rules below and cannot alter them. Please contact a member of your organisation with read/write access.
                            </b>
                        </div>
                    </div>
                </div>
            @endif

            @if( $in_sync )
                <div class="alert alert-success mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa {{ $rsFilters->count() ? 'fa-check' : 'fa-info-circle' }} fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                {{ $rsFilters->count() ? 'Your filters are in sync with our production configuration.' : 'You have no filters in production.' }}
                            </b>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-warning mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-exclamation fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                Your filters are not in sync with our production configuration.{{ $isCustUser ? '' : ' You can continue editing or:' }}
                            </b>
                            @if( !$isCustUser )
                            <div class="float-end d-flex">
                                <form id="form-revert" action="{{ route( 'rs-filter@revert', [ 'cust' => $c->id ] ) }}" method="post">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                    <button type="submit" class="btn btn-warning me-4" id="submit-revert"  title="Revert Changes" data-ixp-confirm="Are you sure you want to revert your changes?" data-ixp-form="#form-revert" data-ixp-button="Revert">
                                        Revert
                                    </button>
                                </form>
                                <form id="form-commit" action="{{ route( 'rs-filter@commit', [ 'cust' => $c->id ] ) }}" method="post">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                    <button type="submit" class="btn btn-warning me-4" id="submit-commit"  title="Commit Changes to Production" data-ixp-confirm="Are you sure you want to commit your changes to production? {{ config( 'ixp_fe.rs-filters.ttl' ) }}" data-ixp-title="Commit Changes" data-ixp-form="#form-commit" data-ixp-button="Commit">
                                        Commit
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if( !$in_sync )
                <h3 class="my-4">Staged Rules (Deploy via Commit above)</h3>
            @endif

            @if( $rsFilters->count() )
                <table id='{{ $in_sync ? 'production-table-list' : 'staged-table-list' }}' class="table table-striped" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th>
                                Peer
                            </th>
                            <th>
                                LAN
                            </th>
                            <th>
                                Protocol
                            </th>
                            <th>
                                Advertised Prefix
                            </th>
                            <th>
                                Advertise Action
                            </th>
                            <th>
                                Received Prefix
                            </th>
                            <th>
                                Receive Action
                            </th>
                            <th>
                                Enabled
                            </th>
                            <th>
                                Order
                            </th>
                            <th>
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $rsFilters as $index => $rsf )
                                                        <tr class="{{ $rsf->enabled ?: 'fst-italic text-decoration-line-through' }}">
                                <td>
                                    @if( $isSuperUser )
                                        @if( $rsf->peer )
                                            <a href="{{ route( 'customer@overview', [ 'cust' => $rsf->peer->id ] ) }}">
                                                {{ $rsf->peer->name }}
                                            </a>
                                        @else
                                            All
                                        @endif
                                    @else
                                        @if( $rsf->peer )
                                            {{ $rsf->peer->name }}
                                        @else
                                            All
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if( $rsf->vlan )
                                        {{ $rsf->vlan->name }}
                                    @else
                                        All
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->protocol() }}
                                </td>
                                <td>
                                    @if( e( $rsf->advertised_prefix ) )
                                        {{ $rsf->advertised_prefix }}
                                    @else
                                        *
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->actionAdvertise() }}
                                </td>
                                <td>
                                    @if( e( $rsf->received_prefix ) )
                                        {{ $rsf->received_prefix }}
                                    @else
                                        *
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->actionReceive() }}
                                </td>
                                <td>
                                    {{ $rsf->enabled ? "Yes" : "No" }}
                                </td>
                                <td>
                                    {{ $rsf->order_by }}
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a class="btn btn-white" id="view-rsf-{{ $rsf->id }}" href="{{ route( 'rs-filter@view' , [ 'rsf' =>  $rsf->id ] ) }}" title="Preview">
                                            <i class="fa fa-eye"></i>
                                        </a>

                                        @if( !$isCustUser )
                                            <a class="btn btn-white" id="edit-rsf-{{ $rsf->id }}" href="{{ route( 'rs-filter@edit' , [ 'rsf' =>  $rsf->id ] ) }}" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            <button type="submit" form="form-toggle-enabled-{{ $rsf->id }}" class="btn btn-white" id="toggle-rsf-{{ $rsf->id }}" title="{{ $rsf->enabled ? "Disable" : "Enable" }}">
                                                <i class="fa {{ $rsf->enabled ? "fa-times-circle" : "fa-check-circle" }}"></i>
                                            </button>
                                            <a class="btn btn-white" id="delete-rsf-{{ $rsf->id }}" data-object-id="{{ $rsf->id }}"  href="{{ route( 'rs-filter@delete' , [ 'rsf' => $rsf->id ]  ) }}" title="Delete" data-ixp-confirm="Do you want to delete this route server filter?" data-ixp-title="Delete Route Server Filter">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                            <button type="submit" name="up" value="1" form="form-change-order-{{ $rsf->id }}" class="btn btn-white" id="change-rsf-order-up-{{ $rsf->id }}" title="Move Up" {{ $rsFilters->first()->id !== $rsf->id ?: "disabled" }}>
                                                <i class="fa fa-arrow-up"></i>
                                            </button>
                                            <button type="submit" name="up" value="0" form="form-change-order-{{ $rsf->id }}" class="btn btn-white" id="change-rsf-order-down-{{ $rsf->id }}" title="Move Down" {{ $rsFilters->last()->id !== $rsf->id ?: "disabled" }}>
                                                <i class="fa fa-arrow-down"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <form method="POST" id="form-toggle-enabled-{{ $rsf->id }}" action="{{ route( "rs-filter@toggle-enable", [ "rsf" => $rsf->id ] ) }}">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                        <input type="hidden" name="enable" value="{{ $rsf->enabled ? 0 : 1 }}">
                                    </form>

                                    <form method="POST" id="form-change-order-{{ $rsf->id }}" action="{{ route( "rs-filter@change-order", [ "rsf" => $rsf->id ] ) }}">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}" />
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                {{ $in_sync ? 'No route server filters have been defined.' : ( $isCustUser ? 'There are no staged filters.' : 'Commit now to remove all filters from production.' ) }}
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                @if( !$isCustUser )
                                    <a class="btn btn-sm btn-white" href="{{ route( "rs-filter@create", [ "cust" => $c->id ] ) }}">
                                        Create Route Filter
                                    </a>
                                @endif
                            </b>
                        </div>
                    </div>
                </div>
            @endif

            @if( !$in_sync )
                <h3 class="my-4">Rules in Production</h3>

                @if( $rsFiltersProd->count() )
                {{-- / note - we name the ABOVE table production-table-list if the tables are in sync --}}
                    <table id='production-table-list' class="table table-striped" width="100%">
                        <thead class="table-light">
                        <tr>
                            <th>
                                Peer
                            </th>
                            <th>
                                LAN
                            </th>
                            <th>
                                Protocol
                            </th>
                            <th>
                                Advertised Prefix
                            </th>
                            <th>
                                Advertise Action
                            </th>
                            <th>
                                Received Prefix
                            </th>
                            <th>
                                Receive Action
                            </th>
                            <th>
                                Enabled
                            </th>
                            <th>
                                Order
                            </th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach( $rsFiltersProd as $index => $rsf )
                                                        <tr class="{{ $rsf->enabled ?: 'fst-italic' }}">
                                <td>
                                    @if( $isSuperUser )
                                        @if( $rsf->peer )
                                            <a href="{{ route( 'customer@overview', [ 'cust' => $rsf->peer->id ] ) }}">
                                                {{ $rsf->peer->name }}
                                            </a>
                                        @else
                                            All
                                        @endif
                                    @else
                                        @if( $rsf->peer )
                                            {{ $rsf->peer->name }}
                                        @else
                                            All
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if( $rsf->vlan )
                                        {{ $rsf->vlan->name }}
                                    @else
                                        All
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->protocol() }}
                                </td>
                                <td>
                                    @if( e( $rsf->advertised_prefix ) )
                                        {{ $rsf->advertised_prefix }}
                                    @else
                                        *
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->actionAdvertise() }}
                                </td>
                                <td>
                                    @if( e( $rsf->received_prefix ) )
                                        {{ $rsf->received_prefix }}
                                    @else
                                        *
                                    @endif
                                </td>
                                <td>
                                    {{ $rsf->actionReceive() }}
                                </td>
                                <td>
                                    {{ $rsf->enabled ? "Yes" : "No" }}
                                </td>
                                <td>
                                    {{ $rsf->order_by }}
                                </td>
                                <td>
                                    <em>{{ $rsf->enabled ? '' : "(disabled)" }}</em>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="alert alert-success mt-4" role="alert">
                        <div class="d-flex align-items-center">
                            <div class="text-center">
                                <i class="fa fa-check fa-2x"></i>
                            </div>
                            <div class="flex-grow-1 ms-3 d-flex">
                                <b class="me-auto my-auto">
                                    There are no filters in production.
                                </b>
                            </div>
                        </div>
                    </div>
                @endif
            @endif

        </div>
    </div>

    @include( 'rs-filter/introduction' )

@endsection
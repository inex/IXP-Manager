@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Router / List
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/routers/">
            Documentation
        </a>
        <a class="btn btn-white" href="{{ route ('router@create') }}">
            <i class="fa fa-plus"></i>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <table id='router-list' class="table table-striped w-100" data-ixp-list>
                <thead class="table-light">
                    <tr>
                        <th>
                            Handle
                        </th>
                        <th>
                            Name
                        </th>
                        <th>
                            Vlan
                        </th>
                        <th>
                            Pair
                        </th>
                        <th data-type="ip-address">
                            Peering IP
                        </th>
                        <th>
                            ASN
                        </th>
                        <th>
                            Last Updated
                        </th>
                        <th>
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $routers as $router )
                                                <tr>
                            <td>
                                {{ $router->handle }}
                            </td>
                            <td>
                                {{ $router->shortname }}
                            </td>
                            <td>
                              <a href="{{ route( "vlan@view", [ "id" => $router->vlan_id ] ) }} ">
                                  {{ $router->vlan->name }}
                              </a>
                            </td>
                            <td>
                                {{ $router->pair?->handle }}
                            </td>
                            <td>
                                {{ $router->peering_ip }}
                            </td>
                            <td>
                                {{ $router->asn }}
                            </td>
                            <td>

                                @if( $router->pause_updates )
                                    <a class="badge text-bg-warning me-2 btn-resume" id="btn-resume-badge-{{ $router->id }}" href="{{ route('router@resume' , [ 'router' => $router->id ] ) }}" title="Resume" data-ixp-confirm="Do you want to resume automatic updates for this router?" data-ixp-title="Resume Router" data-ixp-button="Resume" data-ixp-method="post">
                                        <i class="fa fa-pause"></i>
                                    </a>
                                @endif

                                @if( $router->isUpdating() )

                                    <span class="badge {{ $router->isUpdateTakingLongerThanSeconds( 300 ) ? 'text-bg-danger' : 'text-bg-info' }}" dusk="{{ $router->isUpdateTakingLongerThanSeconds( 300 ) ? 'update-overdue' : 'updating' }}">
                                        <i class="fa fa-spin fa-cog"></i>
                                    </span>
                                    {{ $router->last_update_started->diffForHumans() }}

                                @else

                                    <span title="{{ $router->last_updated?->format('Y-m-d H:i:s') }}">
                                        {{ $router->last_updated ? $router->last_updated->diffForHumans() : '(unknown)' }}
                                    </span>
                                    @if( $router->last_updated && $router->lastUpdatedGreaterThanSeconds( 86400 ) )
                                        <span class="badge text-bg-danger">
                                            <i class="fa fa-exclamation-triangle" title="Last updated more than 1 day ago"></i>
                                        </span>
                                    @endif

                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" href="{{ route('router@view' , [ 'router' => $router->id ] ) }}" title="Preview">
                                        <i class="fa fa-eye"></i>
                                    </a>

                                    <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>

                                    <div class="dropdown-menu dropdown-menu-end">

                                        <a target="_blank" class="dropdown-item" href="{{ route('apiv4-router-gen-config', [ 'handle' => $router->handle ] ) }}">
                                            <i class="fa fa-file"></i> View Configuration
                                        </a>

                                        @if( !config('ixp_fe.frontend.disabled.lg' ) )
                                            <a target="_blank" class="dropdown-item {{ $router->api && $router->api_type  ? '' : 'disabled' }}" href="{{ route('lg::bgp-sum', [ 'handle' => $router->handle ] ) }}">
                                                <i class="fa fa-search"></i> Looking Glass
                                            </a>
                                        @endif

                                        <div class="dropdown-divider"></div>
                                        <h6 class="dropdown-header">
                                            Edit Actions
                                        </h6>

                                        <a class="dropdown-item" href="{{ route('router@edit' , [ 'router' => $router->id ] ) }}" title="Edit">
                                            <i class="fa fa-pencil"></i> Edit Router
                                        </a>

                                        <a class="dropdown-item btn-delete" id="btn-delete-{{ $router->id }}" href="{{ route('router@delete' , [ 'router' => $router->id ] ) }}" title="Delete" data-ixp-confirm="Do you want to delete this router?" data-ixp-title="Delete Router" data-ixp-button="Delete Router">
                                            <i class="fa fa-trash"></i> Delete Router
                                        </a>

                                        <div class="dropdown-divider"></div>
                                        <h6 class="dropdown-header">
                                            Administrative Actions
                                        </h6>

                                        @if( $router->pause_updates )
                                            <a class="dropdown-item btn-resume" id="btn-resume-{{ $router->id }}" href="{{ route('router@resume' , [ 'router' => $router->id ] ) }}" title="Resume" data-ixp-confirm="Do you want to resume automatic updates for this router?" data-ixp-title="Resume Router" data-ixp-button="Resume" data-ixp-method="post">
                                                <i class="fa fa-play"></i> Resume Updates
                                            </a>
                                        @else
                                            <a class="dropdown-item btn-pause" id="btn-pause-{{ $router->id }}" href="{{ route('router@pause' , [ 'router' => $router->id ] ) }}" title="Pause" data-ixp-confirm="Do you want to pause this router from automatic updates?" data-ixp-title="Pause Router" data-ixp-button="Pause" data-ixp-method="post">
                                                <i class="fa fa-pause"></i> Pause Updates
                                            </a>
                                        @endif

                                        <a class="dropdown-item btn-reset-ts" id="btn-reset-ts-{{ $router->id }}" href="{{ route('router@resetUpdateTimestamps' , [ 'router' => $router->id ] ) }}" title="Reset" data-ixp-confirm="Do you want to reset the update timestamps for this router? This is typically something you may need to do when an update script fails or you have corrected an issue." data-ixp-title="Reset Router Update Timestamps" data-ixp-button="Reset" data-ixp-method="post">
                                            <i class="fa fa-clock"></i> Reset Update Timestamps
                                        </a>

                                    </div>
                                </div>

                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
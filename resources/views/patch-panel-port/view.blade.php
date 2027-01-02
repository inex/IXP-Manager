@extends( 'layouts/ixpv4' )

@use( 'IXP\Models\PatchPanelPort' )
@php
    $isSuperUser = Auth::getUser()->isSuperUser();
    $nbSlave = $ppp->duplexSlavePorts()->count();
@endphp

@section( 'page-header-preamble' )
    Patch Panel Port / Cross Connect - {{ $ppp->patchPanel->name }} {{ !$ppp->patchPanel->active ? '[Inactive]' : '' }} :: {{ $ppp->name() }}@endsection

@if( $isSuperUser )
    @section( 'page-header-postamble' )
        <div class="btn-group btn-group-sm" role="group">
            <a class="btn btn-white extra-action" href="{{ route('patch-panel-port@edit' , [ "ppp" => $ppp->id ] ) }}" title="edit">
                <span class="fa fa-pencil"></span>
            </a>

            @include( 'patch-panel-port/action-dd', [
                    'ppp' => $ppp, 'btnClass' => 'btn-group-sm',
                    'tpl' => 'view', 'prefix' => $ppp->patchPanel->port_prefix,
                    'nbSlave' => $nbSlave,
                    'slaveName' => $nbSlave ? $ppp->duplexSlavePorts[ 0 ]->name() : '',
                    'isSuperUser' => $isSuperUser ] )

            <a class="btn btn-white" href="{{ route('patch-panel-port@list-for-patch-panel' , [ "pp" => $ppp->patch_panel_id ] ) }}" title="list">
                <span class="fa fa-table-list"></span>
            </a>
        </div>
    @endsection
@endif

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card mt-4">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        @foreach( $listHistory as $history )
                            @php
                                /** @var PatchPanelPort $history */
                                $current = get_class( $history ) === PatchPanelPort::class;
                            @endphp
                            <li class="nav-item">
                                <a href="#ppp-{{ $current ? '' : 'history-' }}{{ $history->id }}" data-bs-toggle="tab" class="nav-link {{ $current ? ' active current-ppp' : '' }}" >
                                    @if( $current )Current @else {{ $history->ceased_at }} @endif
                                </a>
                            </li>

                            @php
                                if( !$isSuperUser ){ break; /* no history for non-admins */ }
                            @endphp

                        @endforeach
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        @foreach( $listHistory as $history )
                            @php
                                /** @var PatchPanelPort $history */
                                $duplexMasterPort   = $history->duplexMasterPort;
                                $duplexSlavePort    = $history->duplexSlavePorts;

                                $current = get_class( $history ) === PatchPanelPort::class;
                            @endphp
                            @if( $current )
                                @php
                                    $pp = $history->patchPanel;
                                @endphp
                            @else
                                @php
                                    $pp = $history->patchPanelPort->patchPanel;
                                @endphp
                            @endif

                            <div class="tab-pane fade {{ $current ? 'active show' : '' }}" id="ppp-{{ $current ? '' : 'history-' }}{{ $history->id }}">
                                <div class="row">
                                    <div class="col-lg-6 col-md-12">
                                        <table class="table_view_info">
                                            @if( !$current && ( $duplexMasterPort || $duplexSlavePort ) )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Duplex:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        Was part of duplex port with
                                                        @if( $duplexMasterPort )
                                                            {{ $duplexMasterPort->patchPanel->name }}
                                                        @else
                                                            {{ $duplexSlavePort->patchPanel->name }}
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td>
                                                    <b>
                                                        Description:
                                                    </b>
                                                </td>
                                                <td>
                                                    {!! clean( @\parsedown( $history->description ) ) !!}
                                                </td>
                                            </tr>
                                            @if( $current )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Our Reference:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->circuitReference() }}
                                                    </td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td>
                                                    <b>
                                                        Patch Panel:
                                                    </b>
                                                </td>
                                                <td>
                                                    @if( $current )
                                                        @if( $isSuperUser )
                                                            <a href="{{ route( 'patch-panel-port@list-for-patch-panel' , [ 'pp' => $history->patch_panel_id ] ) }}" >
                                                                {{ $history->patchPanel->name }}
                                                            </a>
                                                        @else
                                                            {{ $history->patchPanel->name }}
                                                        @endif
                                                    @else
                                                        @if( $isSuperUser )
                                                            <a href="{{ route( 'patch-panel-port@list-for-patch-panel' , [ 'pp' => $history->patchPanelPort->patchPanel->id ] ) }}" >
                                                                {{ $history->patchPanelPort->patchPanel->name }}
                                                            </a>
                                                        @else
                                                            {{ $history->patchPanelPort->patchPanel->name }}
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <b>
                                                        Patch Panel Port:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $ppp->name() }}
                                                </td>
                                            </tr>

                                        @if( $current )
                                            @if( $history->switchPort )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Switch / Port:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->switchPort->switcher->name }} :: {{ $history->switchPort->name }}
                                                        </td>
                                                    </tr>
                                                @endif
                                            @else
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Switch / Port :
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->switchport }}
                                                    </td>
                                                </tr>
                                            @endif

                                                @if( $history->customer )
                                                    <tr>
                                                        <td>
                                                            <b>
                                                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}:
                                                            </b>
                                                        </td>
                                                        <td>
                                                            @if( !$current )
                                                                {{ $history->customer }}
                                                            @else
                                                                @if( $isSuperUser )
                                                                    <a href="{{ route( 'customer@overview' , [ 'cust' => $history->customer_id ] ) }}" >
                                                                        {{ $history->customer->name }}
                                                                    </a>
                                                                @else
                                                                    {{ $history->customer->name }}
                                                                @endif
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endif

                                                @if( $current )
                                                    <tr>
                                                        <td>
                                                            <b>
                                                                State:
                                                            </b>
                                                        </td>
                                                        <td>
                                                            <div class="float-start my-2 badge text-bg-{{ PatchPanelPort::stateCssClass( $history->state, $isSuperUser ) }}">
                                                                {{ $history->states() }}
                                                            </div>

                                                                @if( $isSuperUser )
                                                                    <div class="float-end dropdown btn-group-sm ms-2">
                                                                        <button class="btn btn-white dropdown-toggle" type="button" id="dropdownMenu1" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                                                            Change State
                                                                        </button>
                                                                        <div class="dropdown-menu" aria-labelledby="dropdownMenu1">
                                                                            @if( $ppp->stateAvailable() || $ppp->stateReserved() || $ppp->statePrewired() || $ppp->stateOther() )
                                                                                <a class="dropdown-item" id="allocate-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@edit-allocate' , [ 'ppp' => $ppp->id ] ) }}">
                                                                                    Allocate
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateAvailable() )
                                                                                <a class="dropdown-item" id="prewired-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@edit-prewired' , [ 'ppp' => $ppp->id ] ) }}">
                                                                                    Set Prewired
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->statePrewired() )
                                                                                <a class="dropdown-item btn-change-status" data-ixp-submit id="prewired-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AVAILABLE ] ) }}">
                                                                                    Unset Prewired
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateOther() )
                                                                                <a class="dropdown-item btn-change-status" data-ixp-submit id="other-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AVAILABLE ] ) }}">
                                                                                    Set Available
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateAvailable() )
                                                                                <a class="dropdown-item btn-change-status" data-ixp-submit id="reserved-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_RESERVED ] ) }}">
                                                                                    Mark as Reserved
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateReserved() )
                                                                                <a class="dropdown-item btn-change-status" data-ixp-submit id="unreserved-{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AVAILABLE ] ) }}">
                                                                                    Unreserve
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateAwaitingXConnect() )
                                                                                <a class="dropdown-item btn-set-connected" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_CONNECTED ] ) }}">
                                                                                    Set Connected
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateAwaitingXConnect() || $ppp->stateConnected() )
                                                                                <a class="dropdown-item btn-request-cease" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AWAITING_CEASE ] ) }}">
                                                                                    Set Awaiting Cease
                                                                                </a>
                                                                            @endif

                                                                            @if( $ppp->stateAwaitingXConnect() || $ppp->stateConnected() || $ppp->stateAwaitingCease() )
                                                                                <a class="dropdown-item btn-set-ceased" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_CEASED ] ) }}">
                                                                                    Set Ceased
                                                                                </a>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                        </td>
                                                    </tr>
                                                    @if( !config( 'ixp_fe.frontend.disabled.logs' ) && $isSuperUser && method_exists( \IXP\Models\PatchPanelPort::class, 'logSubject') )
                                                        <tr>
                                                            <td></td>
                                                            <td>
                                                                <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'PatchPanelPort' , 'model_id' => $ppp->id ] ) }}">
                                                                    View logs
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endif

                                            @if( $current && ( $isSuperUser || $history->stateAwaitingXConnect() ) && $ppp->customer )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Letter of Authority:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        <a class="btn btn-white btn-sm" href="{{ route( 'patch-panel-port-loa@download' , [ 'ppp' => $history->id ] ) }}">
                                                            Download
                                                        </a>
                                                        <a class="btn btn-white btn-sm" target="_blank" href="{{ route( 'patch-panel-port-loa@view' , [ 'ppp' => $history->id ] ) }}">
                                                            View
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endif

                                            <tr>
                                                <td>
                                                    <b>
                                                        Co-location Reference:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->colo_circuit_ref }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <b>
                                                        Co-location Billing Reference:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->colo_billing_ref }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <b>
                                                        Created:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->created_at }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <b>
                                                        Updated:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->updated_at }}
                                                </td>
                                            </tr>
                                        </table>
                                    </div>

                                    <div class="col-lg-6 col-md-12">
                                        <table class="table_view_info">

                                            @if( $isSuperUser )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Ticket Reference:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->ticket_ref }}
                                                    </td>
                                                </tr>
                                            @endif

                                            <tr>
                                                <td>
                                                    <b>
                                                        Assigned At:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->assigned_at }}
                                                </td>
                                            </tr>

                                            @if( $history->connected_at )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Connected At:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->connected_at }}
                                                    </td>
                                                </tr>
                                            @endif

                                            @if( $history->cease_requested_at )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Ceased Requested At:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->cease_requested_at }}
                                                    </td>
                                                </tr>
                                            @endif

                                            @if( $history->ceased_at )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Ceased At:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->ceased_at }}
                                                    </td>
                                                </tr>
                                            @endif

                                            @if( $isSuperUser )
                                                <tr>
                                                    <td>
                                                        <b>
                                                            Internal Use:
                                                        </b>
                                                    </td>
                                                    <td>
                                                        {{ $history->internal_use ? 'Yes' : 'No' }}
                                                    </td>
                                                </tr>
                                            @endif

                                            <tr>
                                                <td>
                                                    <b>
                                                        Chargeable:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->chargeable() }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td>
                                                    <b>
                                                        Owned By:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $history->ownedBy() }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td>
                                                    <b>
                                                        Rack:
                                                    </b>
                                                </td>
                                                <td>
                                                    {{ $pp->cabinet->name }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td>
                                                    <b>
                                                        Facility:
                                                    </b>
                                                </td>
                                                <td>
                                                    @if( $pp )
                                                        {{ $pp->cabinet->location->name }}
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div> <!-- row -->

                                <div class="row">
                                    @if( $isSuperUser )
                                        <div class="col-lg-6 col-md-12 mt-4 mt-lg-0">
                                            <div class="card">
                                                <div class="card-header">
                                                    Public Notes:
                                                    @if( $current )
                                                        <a class="btn btn-white btn-sm float-end btn-edit-notes" data-notes-target="#public-note-tab" data-object-id="{{ $ppp->id }}" href="{{ url()->current() }}" title="edit note" >
                                                            <i class="fa fa-pencil"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                                <div class="card-body" id="public-note-display">
                                                    {!! clean( @\parsedown( $history->notes ) ) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-6 col-md-12 mt-4 mt-lg-0">
                                            <div class="card">
                                                <div class="card-header">
                                                        Private Notes:
                                                    @if( $current )
                                                        <a class="btn btn-white btn-sm float-end btn-edit-notes" data-notes-target="#private-note-tab" data-object-id="{{ $ppp->id }}" href="{{ url()->current() }}" title="edit note" >
                                                            <i class="fa fa-pencil"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                                <div class="card-body" id="private-note-display">
                                                    {!! clean( @\parsedown( $history->private_notes ) ) !!}
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="col-sm-12">
                                            @if( $history->notes )
                                                <div class="card">
                                                    <div class="card-header">
                                                        Notes:
                                                    </div>
                                                    <div class="card-body">
                                                        {!! clean( @\parsedown( $history->notes ) ) !!}
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="row">
                                    @if( $current )
                                        @php
                                            $listFile = $history->patchPanelPortFiles;
                                            $isHistory = false;
                                        @endphp
                                    @else
                                        @php
                                            $listFile = $history->patchPanelPortHistoryFiles;
                                            $isHistory = true;
                                        @endphp
                                    @endif

                                    <div class="col-sm-12 mt-4">
                                        <div class="card">
                                            <div class="card-header d-flex">
                                                    Attached Files
                                                @if( $current )
                                                    @if( Auth::getUser()->isSuperUser() )
                                                        <a class="btn btn-white btn-sm ms-auto btn-upload-file" href="{{ route( 'patch-panel-port-file@upload', [ 'ppp' => $ppp->id ] ) }}" >
                                                            <i class="fa fa-upload"></i>
                                                        </a>
                                                    @endif
                                                @endif
                                            </div>
                                            <div class="card-body">
                                                @if( $listFile->count() > 0 )
                                                    <table class="table table-bordered table-striped w-100" data-ixp-list="plain">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>
                                                                    Name
                                                                </th>
                                                                <th>
                                                                    Size
                                                                </th>
                                                                <th>
                                                                    Type
                                                                </th>
                                                                <th>
                                                                    Uploaded at
                                                                </th>
                                                                <th>
                                                                    Uploaded By
                                                                </th>
                                                                <th>
                                                                    Action
                                                                </th>
                                                            </tr>
                                                        </thead>

                                                        @foreach( $listFile as $file )
                                                            @if( $isSuperUser || !$file->is_private )
                                                                <tr id="file_row_{{ $file->id }}">
                                                                    <td>
                                                                        <div class="d-flex align-items-center gap-3">
                                                                            <div class="me-auto text-break">
                                                                                {{ $file->nameTruncated() }}
                                                                            </div>
                                                                            <i id="file-private-state-{{ $file->id }}"
                                                                               class="fa fa-{{ $file->is_private ? 'lock' : 'unlock' }}"></i>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        {{ $file->sizeFormated() }}
                                                                    </td>
                                                                    <td>
                                                                        <i title='{!! ViewHelper::attr( $file->type ) !!}' class='fa {{ $file->typeAsIcon() }} fa-lg'></i>
                                                                    </td>
                                                                    <td>
                                                                        {{ $file->uploaded_at }}
                                                                    </td>
                                                                    <td>
                                                                        {{ $file->uploaded_by }}
                                                                    </td>
                                                                    <td>
                                                                        <div class="btn-group btn-group-sm" role="group">
                                                                            @if( $isSuperUser )
                                                                                <a class="btn btn-white file-toggle-private" data-object-id="{{ $file->id }}" href="{{ route( $isHistory ? 'patch-panel-port-history-file@toggle-privacy' : 'patch-panel-port-file@toggle-privacy', [ 'file' => $file->id ] ) }}" title="Toggle Public / Private">
                                                                                    <i id="file-toggle-private-i-{{ $file->id }}" class="fa fa-{{ $file->is_private ? 'unlock' : 'lock' }}"></i>
                                                                                </a>
                                                                            @endif

                                                                            <a class="btn btn-white" target="_blank" href="{{ route($isHistory ? 'patch-panel-port-history-file@download' : 'patch-panel-port-file@download' , [ 'file' => $file->id ] ) }}" title="Download">
                                                                                <i class="fa fa-download"></i>
                                                                            </a>

                                                                            @if( $isSuperUser )
                                                                                <a class='btn btn-white' data-object-id='{{ $file->id }}' href="{{ route( $isHistory ? 'patch-panel-port-history-file@delete' : 'patch-panel-port-file@delete', [ 'file' => $file->id ] ) }}" title="Delete" data-ixp-confirm="Do you really want to delete this file?" data-ixp-title="Delete File">
                                                                                    <i class="fa fa-trash"></i>
                                                                                </a>
                                                                                @if( !$isHistory && !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\PatchPanelPortFile::class, 'logSubject') )
                                                                                    <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'PatchPanelPortFile' , 'model_id' => $file->id ] ) }}">
                                                                                        <i class="fa fa-list"></i>
                                                                                    </a>
                                                                                @endif
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                        @endforeach
                                                    </table>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div> <!-- row -->
                            </div>
                            @php
                                if( !$isSuperUser ){ break; /* no history for non-admins */ }
                            @endphp
                        @endforeach
                    </div>
                </div>
            </div>
            @include( 'patch-panel-port/modal' )
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'patch-panel-port/js/action-dd' )
    @include( 'layouts/page-script', [ 'script' => 'patch-panel-port/view' ] )
@endsection

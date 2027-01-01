@extends( 'layouts/ixpv4' )

@use( 'IXP\Models\PatchPanelPort' )
@php
    $pppname = $ppp->name();
@endphp

@section( 'page-header-preamble' )
    Patch Panel Port
    /
    Edit&nbsp;&nbsp;[{{ $ppp->patchPanel->name }} {{ !$ppp->patchPanel->active ? '[Inactive]' : '' }} - {{ $pppname }}]
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ route('patch-panel-port@list-for-patch-panel' ,  [ 'pp' => $ppp->patch_panel_id ]  ) }}" title="list">
            <span class="fa fa-table-list"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    @if( !$allocating && !$prewired )
        <div class="alert alert-warning" role="alert">
            <div class="d-flex align-items-center">
                <div class="text-center">
                    <i class="fa fa-exclamation-circle fa-2x"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <b>Note:</b>
                    IXP Manager provides context-aware actions for allocating / setting connected / requested ceases / ceasing a patch
                    panel port and these <i>do the right thing</i>. As such, editing a patch panel port manually through this
                    interface is discouraged for lifecycle changes.
                </div>
            </div>
        </div>
    @endif

    {!! AlertContainer::html() !!}

    {!! Former::open()->method( 'PUT' )
        ->action( route( 'patch-panel-port@update', [ 'ppp' => $ppp->id ] ) )
        ->customInputWidthClass( 'col-lg-4 col-md-4 col-sm-6' )
        ->customLabelWidthClass( 'col-lg-3 col-md-4 col-sm-4' )
        ->actionButtonsCustomClass( "grey-box") !!}

    @if( !$allocating && !$prewired )
        {!! Former::text( 'number' )
                        ->readonly()
            ->label( 'Patch Panel Port Name' )
            ->forceValue( e( $pppname ) ) !!}

        {!! Former::text( 'patch_panel' )
                        ->readonly()
            ->label( 'Patch Panel' ) !!}

        {!! Former::text( 'cabinet_name' )
            ->label( 'Rack' )
            ->disabled( 'disable' ) !!}

        {!! Former::text( 'colocation_centre' )
            ->label( 'Colocation Centre' )
            ->disabled( true ) !!}
    @endif

    {!! Former::text( 'description' )
            ->label( 'Description' )
            ->blockHelp( 'A one line short description to be shown in the list of patch panel ports. '
                . 'Just enough to help explain the port\'s purpose. Detailed information should be '
                . 'placed in the notes below. Can also be used to explain a reserved / broken / '
                . 'other port. Note that this is parsed as Markdown.<br><br>'
                . '<b>NB: A description is discouraged for ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' ports connected to a switch. '
                . 'The ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' name and switch port <em>are the description</em></b>.' ) !!}

    @if( !$prewired )
        {!! Former::text( 'colo_circuit_ref' )
            ->label( 'Colocation Circuit Reference' )
            ->blockHelp( 'The cross connect reference as provided by the colocation provider.' ) !!}

        {!! Former::text( 'colo_billing_ref' )
            ->label( 'Colocation Billing Reference' )
            ->blockHelp( 'The cross connect billing reference as provided by the colocation provider.' ) !!}

        {!! Former::text( 'ticket_ref' )
            ->label( 'Ticket Reference(s)' )
            ->blockHelp( 'This is a free text field to allow you to add helpdesk ticket reference(s) associated with your member for this connection.' ) !!}
    @endif

    {!! Former::checkbox( 'duplex' )
        ->label( 'Duplex connection?' )
        ->value( 1 )
        ->inline()
        ->blockHelp('Typically fibre connections are <em>duplex connections</em> in that they use two ports. If this is the '
            . 'case, check this and select the partner port. <em>Duplex ports should generally start with an odd number and '
            . 'have an even numbered partner port (assuming port numbering starts from 1).</em>' ) !!}

    <span id='duplex-port-area' class='collapse'>
        {!! Former::select( 'partner_port' )
            ->label( 'Partner Port' )
            ->fromQuery( $partnerPorts, fn ( $model ) => e( $model->name ) )
            ->placeholder( 'Choose a partner port' )
            ->addClass( 'chzn-select' )
            ->blockHelp( 'The second half of the duplex port.' ) !!}
    </span>

    <div class="form-text text-muted former-help-text">
        <div class="card bg-light mb-4">
            <div class="card-body ">
                You have a number of options when assigning a port:
                <ul>
                    <li>
                        If you have pre-wired the patch panel to a port, enter the switch and port here. So long as no {{ config( 'ixp_fe.lang.customer.one' ) }} has been
                        assigned to the switch port, the patch panel port will remain available but will be marked as connected to
                        the given switch port in the patch panel port list.
                    </li>
                    <li>
                        If the switch port has been allocated to a {{ config( 'ixp_fe.lang.customer.one' ) }}, then this patch panel port will also be allocated to that {{ config( 'ixp_fe.lang.customer.one' ) }}.
                        The backend logic will detect if this is the case and update the {{ config( 'ixp_fe.lang.customer.one' ) }} field. Conversely, if you choose a {{ config( 'ixp_fe.lang.customer.one' ) }}
                        first, the switch / switch port dropdowns will be populated with only that {{ config( 'ixp_fe.lang.customer.owner' ) }} assigned ports.
                    </li>
                    <li>
                        Sometimes you will get cross connects that are not intended to be connected to peering switches (e.g. connections to
                        co-located {{ config( 'ixp_fe.lang.customer.one' ) }} equipment, IXP metro connections, etc.). In these cases, just select the {{ config( 'ixp_fe.lang.customer.one' ) }} (and if it's the IXP
                        itself, select the IXP {{ config( 'ixp_fe.lang.customer.one' ) }}) and leave switch / switch port unselected.
                    </li>
                </ul>

                If you need to reset these fields, just click either of the <em>Reset</em> button.
            </div>
        </div>
    </div>

    <div class="card bg-light mb-4">
        <div class="card-body d-flex ">
            <div class="me-auto col-lg-11 col-md-10">
                {!! Former::select( 'switch' )
                    ->label( 'Switch' )
                    ->fromQuery( $switches, fn ( $model ) => e( $model->name ) )
                    ->placeholder( 'Choose a switch' )
                    ->addClass( 'chzn-select' )
                    ->append(  $ppp->switchPort ? "<span class='badge text-bg-info'> Was " . e( $ppp->switchPort->switcher->name ) . " </span>"  : '' ) !!}

                {!! Former::select( 'switch_port_id' )
                    ->label( 'Switch Port' )
                    ->fromQuery( $switchPorts, fn ( $model ) => e( $model->name ) )
                    ->placeholder( 'Choose a switch port' )
                    ->addClass( 'chzn-select' )
                    ->append(  $ppp->switchPort ? "<span class='badge text-bg-info'> Was " . e( $ppp->switchPort->name ) . " </span>" : '' ) !!}
            </div>

            <div class="my-auto">
                <button id="reset-switch" class="btn btn-white d-flex">
                    <i class="my-auto fa fa-retweet"></i>
                    &nbsp;Reset
                </button>
            </div>
        </div>
    </div>

    @if( !$prewired )
        <div class="card bg-light mb-4">
            <div class="card-body d-flex">
                <div class="me-auto col-lg-11 col-md-10">
                    {!! Former::select( 'customer_id' )
                        ->label( e( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) )
                        ->addOption( 'Choose a ' . e( config( 'ixp_fe.lang.customer.one' ) ), '', [ 'disabled' => 'disabled' ] )
                        ->fromQuery( $customers , fn ( $model ) => e( $model->name ) )
                        ->addClass( 'chzn-select' )
                        ->append(  $ppp->customer ? "<span class='badge text-bg-info'> Was " . e( $ppp->customer->name ). " </span>" : '' ) !!}
                </div>

                <div class="my-auto">
                    <button id="resetCustomer" class="btn btn-white d-flex">
                        <i class="my-auto fa fa-retweet"></i>
                        &nbsp;Reset
                    </button>
                </div>
            </div>
        </div>
    @endif

    {!! Former::select( 'state' )
        ->label( 'Patch Panel Port Status' )
        ->options( $states )
        ->placeholder( 'Choose a states' )
        ->addClass( 'chzn-select' )
        ->blockHelp( 'The state of the patch panel port.' )
        ->disabled( $prewired ? true : false ) !!}

    @if( $allocating )
        <span id='pi_status_area' class='collapse'>
            {!! Former::select( 'pi_status' )
                ->label( 'Physical Interface Status' )
                ->options( \IXP\Models\PhysicalInterface::$STATES )
                ->placeholder( 'Choose a status' )
                ->addClass( 'chzn-select' )
                ->blockHelp( 'This allows you to update the physical interface status when updating the patch panel port status. '
                    . '<b>The current state is shown by default.</b>' ) !!}
        </span>
    @endif

    @if( !$prewired )
        <div class="row mb-3">
            <div class="col-sm-8">
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-body-note nav-link active" href="#body1">Public Notes</a>
                            </li>
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-preview-note nav-link " href="#preview1">Preview</a>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-content card-body">
                        <div role="tabpanel" class="tab-pane show active" id="body1">
                            {!! Former::textarea( 'notes' )
                                ->id( 'notes' )
                                ->class( 'notes' )
                                ->label( '' )
                                ->rows( 20 )
                                ->blockHelp( "These notes are visible (but not editable) to the member. You can use markdown here." ) !!}
                        </div>
                        <div role="tabpanel" class="tab-pane" id="preview1">
                            <div class="bg-light p-4 well-preview">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row mb-3 mt-4 mb-4">
        <div class="col-sm-8">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-body-note nav-link active" href="#body2">Private Notes</a>
                        </li>
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-preview-note nav-link" href="#preview2">Preview</a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content card-body">
                    <div role="tabpanel" class="tab-pane show active" id="body2">
                        {!! Former::textarea( 'private_notes' )
                            ->id( 'private_notes' )
                            ->label( '' )
                            ->class( 'notes' )
                            ->rows( 20 )
                            ->blockHelp( "These notes are <b>NOT</b> visible to the member. You can use markdown here." ) !!}
                    </div>
                    <div role="tabpanel" class="tab-pane" id="preview2">
                        <div class="bg-light p-4 well-preview" style="background: rgb(255,255,255);">
                            Loading...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if( !$prewired )
        @if( !$allocating )
            {!! Former::date( 'assigned_at' )
                ->label( 'Assigned At' )
                ->append( '<button class="btn-white btn" type="button" data-ixp-fill="#assigned_at" data-ixp-value="' . now()->format( 'Y-m-d' ) . '">Today</button>' )
                ->blockHelp( 'help text' ) !!}

            {!! Former::date( 'connected_at' )
                ->label( 'Connected At' )
                ->append( '<button class="btn-white btn" type="button" data-ixp-fill="#connected_at" data-ixp-value="' . now()->format( 'Y-m-d' ) . '">Today</button>' )
                ->blockHelp( 'help text' ) !!}

            {!! Former::date( 'cease_requested_at' )
                ->label( 'Ceased Requested At' )
                ->append( '<button class="btn-white btn" type="button" data-ixp-fill="#cease_requested_at" data-ixp-value="' . now()->format( 'Y-m-d' ) . '">Today</button>' )
                ->blockHelp( 'help text' ) !!}

            {!! Former::date( 'ceased_at' )
                ->label( 'Ceased At' )
                ->append( '<button class="btn-white btn" type="button" data-ixp-fill="#ceased_at" data-ixp-value="' . now()->format( 'Y-m-d' ) . '">Today</button>' )
                ->blockHelp( 'help text' ) !!}

            {!! Former::text( 'last_state_change' )
                ->label( 'Last State change At' )
                ->blockHelp( 'help text' )
                ->disabled( true ) !!}
        @endif

        {!! Former::select( 'chargeable' )
            ->label( 'Chargeable' )
            ->options( PatchPanelPort::$CHARGEABLES )
            ->addClass( 'chzn-select' )
            ->blockHelp( 'Usually IXPs request their members to <em>come to them</em> and bear the costs of that. '
                . 'However, sometimes a co-location facility may charge the IXP for a half circuit or the IXP may need '
                . 'order and pay for the connection. This can be used, for example, to reconcile billing.' ) !!}

        {!! Former::radios( 'Internal Use' )
            ->radios([
                'Yes' => ['name' => 'internal_use', 'value' => '1' ],
                'No'  => ['name' => 'internal_use', 'value' => '0' ],
            ])->inline()->check( $ppp->internal_use ? '1' : '0' )
            ->blockHelp( 'Indicates that this cross connect is for IXP use rather than relating to a member.' ) !!}

        {!! Former::select( 'owned_by' )
            ->label( 'Owned By' )
            ->options( PatchPanelPort::$OWNED_BY )
            ->placeholder( 'Choose who ordered it' )
            ->addClass( 'chzn-select' )
            ->blockHelp( 'Indicates who ordered the cross connect / who the contracting entity is.' ) !!}
    @endif

    {!! Former::hidden( 'patch_panel_port_id' )
        ->value( $ppp->id ) !!}

    {!! Former::hidden( 'allocated' )
        ->id( 'allocated' )
        ->value( $allocating ) !!}

    {!! Former::hidden( 'prewired' )
        ->id( 'prewired' )
        ->value( $prewired ) !!}

    {!! Former::hidden( 'patch_panel_id' )
        ->id( 'patch_panel_id' )
        ->value( $ppp->patch_panel_id ) !!}

    @if( $prewired )
        {!! Former::hidden( 'state' )
            ->id( 'state' )
            ->forceValue( PatchPanelPort::STATE_PREWIRED ) !!}
    @endif

    {!! Former::actions( Former::primary_submit( 'Save Changes' )->class( "mb-2 mb-sm-0" ),
        Former::secondary_link( 'Cancel' )->href( route ( 'patch-panel-port@list-for-patch-panel' , [ 'pp' => $ppp->patch_panel_id ] ) )->class( "mb-2 mb-sm-0" ),
        Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
    ) !!}

    {!! Former::close() !!}

@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [
        'script' => 'patch-panel-port/edit',
        'data'   => [
            'id'           => $ppp->id,
            'isDuplex'     => (bool)$hasDuplex,
            'isPrewired'   => (bool)$prewired,
            'isAllocating' => (bool)$allocating,
            'heading'      => '### ' . now()->format( 'Y-m-d' ) . ' - ' . Auth::getUser()->username . " \n\n\n\n",
            'switches'     => collect( $switches )->map( fn( $s ) => [ 'id' => $s->id, 'name' => $s->name ] )->values(),
            'customers'    => collect( $customers )->map( fn( $c ) => [ 'id' => $c->id, 'name' => $c->name ] )->values(),
            'customerName' => config( 'ixp_fe.lang.customer.one' ),
            'types'        => \IXP\Models\SwitchPort::$TYPES,
            'current'      => $ppp->switchPort ? [ 'id' => $ppp->switch_port_id, 'switchId' => $ppp->switchPort->switchid, 'name' => $ppp->switchPort->name, 'type' => $ppp->switchPort->type ] : null,
            'urls'         => [
                'switch'     => url( 'admin/api/v4/switch' ),
                'switchPort' => url( 'admin/api/v4/switch-port' ),
                'customer'   => url( 'admin/api/v4/customer' ),
            ],
        ],
    ] )
@endsection
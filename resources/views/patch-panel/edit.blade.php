@extends( 'layouts/ixpv4' )

@use( 'IXP\Models\PatchPanelPort' )

@section( 'title' )
    <a href="{{ route( 'patch-panel@list' ) }}">Patch Panels</a>
@endsection

@section( 'page-header-preamble' )
    Patch Panels
    /
    @if( $pp )
    Edit: {{ $pp->name }} {{ !$pp->active ? '[Inactive]' : '' }}
    @else
    Create
    @endif
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ route('patch-panel@list' ) }}" title="Patch panel list">
            <i class="fa fa-table-list"></i>
        </a>
        @if( $pp )
            <a class="btn btn-white" href="{{ route( 'patch-panel-port@list-for-patch-panel', [ 'pp' => $pp->id ] ) }}" title="Show patch panel ports">
                <i class="fa fa-list"></i>
            </a>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-white dropdown-toggle extra-action" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Action
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-submenu">
                        <a class="dropdown-item submenu" tabindex="-1" href="#">
                            Change unused ports <i class="fa fa-caret-down"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-l">
                            <li class="dropdown-submenu">
                                <a class="dropdown-item submenu" tabindex="-1" href="#">
                                    Set duplex <i class="fa fa-caret-down"></i>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-l">
                                    @foreach( [ 'duplex' => 'Duplex', 'simplex' => 'Simplex' ] as $mode => $name )
                                        <a class="dropdown-item" tabindex="-1" href="{{ route( 'patch-panel@set-unused-ports-duplex', [ 'pp' => $pp->id, 'mode' => $mode ] ) }}" data-ixp-submit>
                                            {{ $name }}
                                        </a>
                                    @endforeach
                                </ul>
                            </li>

                            @foreach( [
                                'all'        => 'Set status',
                                'reserved'   => 'Set reserved ports',
                                'unreserved' => 'Set unreserved ports',
                            ] as $scope => $label )
                                <li class="dropdown-submenu">
                                    <a class="dropdown-item submenu" tabindex="-1" href="#">
                                        {{ $label }} <i class="fa fa-caret-down"></i>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-l">
                                        @foreach( PatchPanelPort::$INITIAL_PORT_STATES as $state => $name )
                                            @continue( $scope === 'reserved' && $state === PatchPanelPort::STATE_RESERVED )
                                            <a class="dropdown-item" tabindex="-1" href="{{ route( 'patch-panel@set-unused-ports-state', [ 'pp' => $pp->id, 'scope' => $scope, 'state' => $state ] ) }}" data-ixp-submit>
                                                {{ $name }}
                                            </a>
                                        @endforeach
                                    </ul>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                </ul>
            </div>

            <a class="btn btn-white" href="{{ route( 'patch-panel@view', [ "pp" => $pp->id ] ) }}" title="Patch panel view">
                <i class="fa fa-eye"></i>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            @if( $pp )
                <div class="alert alert-info" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-question-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            To add additional ports to an existing patch panel, add the number of ports <b>you want to add</b> in <em>Add Number of Ports</em> below.
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body">

                    {!! Former::open()
                        ->method(  $pp ? 'PUT' : 'POST' )
                        ->action( $pp ? route( 'patch-panel@update', [ 'pp' => $pp->id  ] ) : route( 'patch-panel@store' ) )
                        ->customInputWidthClass( 'col-lg-4 col-md-6 col-sm-6' )
                        ->customLabelWidthClass( 'col-sm-4 col-md-4 col-lg-3' )
                        ->actionButtonsCustomClass( "grey-box") !!}

                    {!! Former::text( 'name' )
                        ->dataIxpCopyTo( '#colo_reference' )
                        ->label( 'Name' )
                        ->blockHelp( "The name / reference for the patch panel, displayed throughout IXP Manager. "
                            . "Using the co-location provider's reference is probably the sanest / least confusing option." ) !!}

                    {!! Former::text( 'colo_reference' )
                        ->label( 'Colocation reference' )
                        ->blockHelp( 'The reference the facility/co-location provider has assigned to this patch panel.' ) !!}

                    {!! Former::select( 'cabinet_id' )
                        ->label( 'Rack' )
                        ->fromQuery( $cabinets, fn ( $model ) => e( $model->name ) )
                        ->placeholder( 'Choose a rack' )
                        ->addClass( 'chzn-select' ) !!}

                    {!! Former::select( 'mounted_at' )
                        ->label( 'Mounted At' )
                        ->options(   \IXP\Models\PatchPanel::$MOUNTED_AT )
                        ->placeholder( '---' )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( 'Is this patch panel mounted at the front or rear of the rack?' ) !!}

                    {!! Former::number( 'u_position' )
                        ->label( 'U Position' )
                        ->blockHelp( "Rack 'U' position of patch panel" ) !!}

                    {!! Former::select( 'cable_type' )
                        ->label( 'Cable Type' )
                        ->options(   \IXP\Models\PatchPanel::$CABLE_TYPES )
                        ->placeholder( 'Choose a Cable Type' )
                        ->addClass( 'chzn-select' ) !!}

                    {!! Former::select( 'connector_type' )
                        ->label( 'Connector Type' )
                        ->options( \IXP\Models\PatchPanel::$CONNECTOR_TYPES )
                        ->placeholder( 'Choose a Connector Type')
                        ->addClass( 'chzn-select' ) !!}

                    {!! Former::number( 'numberOfPorts' )
                        ->label( ( $pp ? 'Add ' : '' ) . 'Number of Ports' )
                        ->append( '<button class="btn-white btn rounded-end" id="icon-nb-port" type="button" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-placement="left" title="Help - Number of Ports" data-bs-content="Note that duplex ports should be entered as two ports."><i class="nb-port fa fa-info-circle"></i></button>' )
                        ->min( 0 )
                        ->blockHelp(
                            $pp ? 'There are ' . $pp->patchPanelPorts()->count() . " ports in this panel already. Enter the number of ports <b> you want to add</b> above."
                                . " <b>Note that duplex ports should be entered as two ports.</b>"
                                : 'Please set the number of ports that you want to create for this patch panel. <b>Note that duplex ports should be entered as two ports.</b>'
                        ) !!}

                    @if( !$pp )
                        {!! Former::checkbox( 'create_ports_as_duplex' )
                            ->label( 'Create ports as duplex pairs' )
                            ->text( '&nbsp;' )
                            ->value( 1 )
                            ->inline()
                            ->blockHelp( 'Pair each unused odd-numbered port with the following even-numbered port.' ) !!}

                        {!! Former::select( 'initial_port_state' )
                            ->label( 'Initial port state' )
                            ->options( PatchPanelPort::$INITIAL_PORT_STATES )
                            ->addClass( 'chzn-select' )
                            ->blockHelp( 'Set the initial state of all ports created for this patch panel.' ) !!}
                    @endif

                    {!! Former::text( 'port_prefix' )
                        ->label( 'Port Name Prefix' )
                        ->placeholder( 'Optional port prefix' )
                        ->blockHelp( "This is optional. As an example, you may want to prefix individual fibre strands in a duplex port with "
                            . "<code>F</code> which would mean the name of a duplex port would be displayed as <code>F1/F2</code>." ) !!}

                    {!! Former::select( 'chargeable' )
                        ->label( 'Chargeable' )
                        ->options( PatchPanelPort::$CHARGEABLES )
                        ->select( $pp->chargeable ?? PatchPanelPort::CHARGEABLE_NO )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( 'Usually IXPs request their members to <em>come to them</em> and bear the costs of that. '
                            . 'However, sometimes a co-location facility may charge the IXP for a half circuit or the IXP may need '
                            . 'order and pay for the connection. Setting this only sets the default option when allocating ports to '
                            . 'members later.' ) !!}

                    {!! Former::date( 'installation_date' )
                        ->label( 'Installation Date' )
                        ->append( '<button class="btn-white btn rounded-end" id="date-today" type="button" data-ixp-fill="#installation_date" data-ixp-value="' . date( 'Y-m-d' ) . '">Today</button>' )
                        ->value( date( 'Y-m-d' ) ) !!}

                    {!! Former::select( 'colo_pp_type' )
                        ->label( 'Co-lo Patch Panel Port Type' )
                        ->options( \IXP\Models\PatchPanel::$COLO_PP_TYPES )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( 'Specify whether the co-location provider uses simplex ("Port 1") or duplex ("fibre 1 / fibre 2")'
                            . 'notation in their cross-connect database.' ) !!}

                    {!! Former::checkbox( 'active' )
                            ->label( 'Active?' )
                            ->text( '&nbsp;' )
                            ->value( 1 )
                            ->inline()
                            ->blockHelp( 'Set whether this patch panel is active or not. This setting may only be changed when all patch panel ports are <em>available for use</em>, that is, having states consisting only of  ' .
                                collect(PatchPanelPort::$AVAILABLE_STATES)->map(fn(int $state) => "'" . PatchPanelPort::$STATES[ $state ] . "'")->implode(", ")
                            ) !!}

                    <div class="row mb-3">
                        <div class="col-sm-8">
                            <div class="card mt-4">
                                <div class="card-header">
                                    <ul class="nav nav-tabs card-header-tabs">
                                        <li role="presentation" class="nav-item">
                                            <a class="tab-link-body-note nav-link active" href="#body">Facility Notes</a>
                                        </li>
                                        <li role="presentation" class="nav-item">
                                            <a class="tab-link-preview-note nav-link" href="#preview">Preview</a>
                                        </li>
                                    </ul>
                                </div>

                                <div class="tab-content card-body">
                                    <div role="tabpanel" class="tab-pane show active" id="body">
                                        {!! Former::textarea( 'location_notes' )
                                            ->id( 'location_notes' )
                                            ->label( '' )
                                            ->rows( 10 )
                                            ->blockHelp( "These notes are included on connection and other emails to help co-location providers correctly identify their 
                                            own co-location references. These notes will be parsed as Markdown." ) !!}
                                    </div>
                                    <div role="tabpanel" class="tab-pane" id="preview">
                                        <div class="bg-light p-4 well-preview">
                                            Loading...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {!! Former::actions(
                        Former::primary_submit( $pp ? 'Save Changes' : 'Create' )->class( "mb-2 mb-sm-0" ),
                        Former::secondary_link( 'Cancel' )->href(  route( 'patch-panel@list' ) )->class( "mb-2 mb-sm-0" ),
                        Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
                    ) !!}

                    {!! Former::close() !!}
                </div>
            </div>
        </div>
    </div>

@endsection
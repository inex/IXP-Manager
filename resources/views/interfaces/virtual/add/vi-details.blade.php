
@if( $cb )
    <div class="alert alert-warning mt-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center">
                <i class="fa fa-exclamation-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                The Virtual Interface belongs to a Core Bundle: ensure you match any changes to MTU, 802.1q framing, etc. to the other half which can be
                <a href="{{ route('core-bundle@edit' , [ 'cb' => $cb->id ]) }}"> accessed by clicking here </a>
            </div>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-body">
        {!! Former::open()->method( $vi ? 'PUT' :'POST' )
            ->action( $vi ? route( 'virtual-interface@update', [ 'vi' => $vi->id ] ) : route( 'virtual-interface@store' ) )
            ->customInputWidthClass( 'col-lg-6 col-md-7' )
            ->customLabelWidthClass( 'col-lg-4 col-md-5' )
            ->actionButtonsCustomClass( "grey-box") !!}

        <div class="col-lg-12">
            <div class="row">
                <div class="col-sm-6">
                    {!! Former::select( 'custid' )
                        ->label( e( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) )
                        ->fromQuery( $custs , fn ( $model ) => e( $model->name ) )
                        ->placeholder( ViewHelper::attr( 'Choose a ' . config( 'ixp_fe.lang.customer.one' ) ) )
                        ->addClass( 'chzn-select' )
                        ->disabled( $selectedCust ? true : false )
                        ->blockHelp( 'The ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' who owns this virtual interface.' ) !!}

                    @if( $selectedCust )
                        {!! Former::hidden( 'custid' )
                            ->forceValue( $selectedCust->id ) !!}
                    @endif

                    @if( $vi && !$vi->trunk && $vi->vlanInterfaces()->count() > 1 )
                        <div class="alert alert-warning mt-4" role="alert">
                            <div class="d-flex align-items-center">
                                <div class="text-center">
                                  <i class="fa fa-exclamation-circle fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                  <b class="badge text-bg-warning">WARNING</b>
                                  802.1q framing is not set but there is more than one VLAN interface:
                                </div>
                            </div>
                        </div>
                    @endif

                    {!! Former::checkbox( 'trunk' )
                        ->label( '&nbsp;' )
                        ->text( 'Use 802.1q framing' )
                        ->inline()
                        ->blockHelp( 'Indicates if operators / provisioning systems should configure this port with 802.1q framing / tagged packets.' )
                        ->value( 1 ) !!}

                    @if( $vi && !$vi->lag_framing && $vi->physicalInterfaces()->count() > 1 )
                        <div class="alert alert-warning mt-4" role="alert">
                            <div class="d-flex align-items-center">
                                <div class="text-center">
                                    <i class="fa fa-exclamation-circle fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <b class="badge text-bg-warning">WARNING</b>
                                    LAG framing is not set but there is more than one physical interface. This may be intended but should be verified:
                                </div>
                            </div>
                        </div>
                    @endif

                    {!! Former::checkbox( 'lag_framing' )
                        ->label( '&nbsp;' )
                        ->text( 'Link aggregation / LAG framing' )
                        ->inline()
                        ->blockHelp( 'Indicates if operators / provisioning systems should enable LAG framing such as LACP. <br/><br/>Mandatory where there is more than one phsyical interface.<br/><br/> Otherwise optional where a member requests a single member LAG for ease of upgrades.' )
                        ->value( 1 ) !!}

                    <div id='fastlacp-area' style="{{ old( 'fastlacp' ) || ( $vi && $vi->lag_framing ) ? "" : "display: none" }}">
                        {!! Former::checkbox( 'fastlacp' )
                            ->label( '&nbsp;' )
                            ->text( 'Use Fast LACP' )
                            ->inline()
                            ->blockHelp( 'When LACP is used for LAG framing, indicates if operators / provisioning systems should enable fast LACP.' )
                            ->value( 1 ) !!}
                    </div>

                    @if( $vi && $vi->bundleName() )
                        <div class="row mb-3">
                            <label for="custid" class="col-form-label col-sm-4">
                                Bundle Name
                            </label>
                            <div class="col-sm-6">
                                <label class="">
                                    <b>
                                        <code>
                                            {{ $vi->bundleName() }}
                                        </code>
                                    </b>
                                </label>
                            </div>
                        </div>
                    @endif

                    @if( $vi && $vi->type() )
                        <div class="row mb-3">
                            <label class="col-form-label col-sm-4">
                                Type
                            </label>
                            <div class="col-sm-6">
                                <span class="badge @if( $vi->typePeering() ) text-bg-success @elseif( $vi->typeFanout() )text-bg-secondary @elseif( $vi->typeReseller() )text-bg-dark @else text-bg-info @endif">
                                    {{ $vi->resolveType() }}
                                </span>

                                @if( $vi->physicalInterfaces()->count() === 1 )
                                    @php
                                        $pi = $vi->physicalInterfaces[ 0 ]; /** @var \IXP\Models\PhysicalInterface $pi */
                                    @endphp
                                    @if( $pi->fanoutPhysicalInterface && $vi->typePeering() )
                                        <span class="ms-2">
                                            <a href="{{ route( 'virtual-interface@edit' , [ 'vi' => $pi->fanoutPhysicalInterface->virtualinterfaceid ] ) }}" >
                                                See fanout port
                                            </a>
                                        </span>
                                    @elseif( $pi->peeringPhysicalInterface &&  $vi->typeFanout() )
                                        <span class="ms-2">
                                            <a href="{{ route( 'virtual-interface@edit' , [ 'vi' => $pi->peeringPhysicalInterface->virtualinterfaceid ] ) }}" >
                                                See peering port
                                            </a>
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <div id='advanced-area' class="col-sm-6 mt-4 mt-sm-0 collapse">
                    {!! Former::text( 'name' )
                        ->label( 'Virtual Interface Name' )
                        ->blockHelp( 'Ordinarily this is left blank. In the case of LAGs with provisioning systems, this is used to indicate the '
                            . 'interface base name for LAGs. E.g. on a Cisco, this would be <code>Port-Channel</code>.<br><br>'
                            . 'Some systems require trailing white space after the name. For this, use double-quotes which will '
                            . 'be removed automatically. E.g. for a Force10 device, enter: <code>"Port-channel "</code>.' ) !!}

                    {!! Former::text( 'description' )
                        ->label( 'Description' )
                        ->blockHelp( 'Free text, currently unusued.' ) !!}

                    {!! Former::number( 'channelgroup' )
                        ->label( 'Channel Group Number' )
                        ->blockHelp( 'Ordinarily this is left blank. In the case of LAGs with provisioning systems, this is used to indicate the '
                            . 'unique LAG number where required.' ) !!}

                    {!! Former::number( 'mtu' )
                        ->label( 'MTU' )
                        ->blockHelp( 'The IP (layer 3) MTU to configure on an interface. Typically on an IXP, jumbo frames at enabled at layer 2 '
                            . ' while IXP participants are advised to use an IP MTU of 1500. Higher IP MTUs are configured here for core ports '
                            . ' for underlays such as VxLAN.') !!}
                </div>

                @if( $vi )
                    {!! Former::hidden( 'cust' )
                        ->id( 'cust' )
                        ->forceValue( $vi->customer->id ) !!}
                @endif

                @php
                    if( $cb ) {
                        $bbtn = '<a href="' . route( 'core-bundle@edit', [ 'cb' => $cb->id ] ) . '" class="btn btn-secondary mb-2 mb-md-2 mb-lg-0">Return to Core Bundle</a>';
                    } elseif( $vi ) {
                        $bbtn  = '<a href="' . route( "customer@overview" , [ 'cust' => $vi->customer->id, "tab" => "ports" ] ) . '" class="btn btn-secondary mb-2 mb-md-2 mb-lg-0">Return to ' . e( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) . ' Overview</a>';
                        $confirm = view( 'interfaces/common/confirm-delete', [ 'name' => 'Virtual Interface', 'fields' => [ 'user' => $vi->custid ], 'related' => ViewHelper::resellerMode() && ( count( $vi->peeringPhysicalInterface() ) || count( $vi->fanoutPhysicalInterface() ) ) ] )->render();
                        $bbtn .= '<a class="collapse btn btn-danger mb-2 mb-md-2 mt-lg-2 ms-1" id="delete-vi-' . $vi->id . '" href="' . route( 'virtual-interface@delete', [ 'vi' => $vi->id ]  ) . '" ' . $confirm . ' >Delete Interface</a>';
                    } else {
                        $bbtn = '<a href="' . route( 'virtual-interface@list' ) . '" class="btn btn-secondary mmb-2 mb-md-2 mb-lg-0" >Cancel</a>';
                    }
                @endphp

                {!! Former::actions(
                    Former::primary_submit( $vi ? 'Save Changes' : 'Create' )->class( "mb-2 mb-md-2 mb-lg-0" )->id( "submit-form" ),
                    Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-md-2 mb-lg-0" ),
                    '<a class="btn btn-secondary mb-2 mb-md-2 mb-lg-0" href="#" id="advanced-options">Advanced Options</a>',
                    $bbtn
                )->id('btn-group') !!}

                {!! Former::close() !!}
            </div>
        </div>
    </div>
</div>
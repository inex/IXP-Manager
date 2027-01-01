@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    VLAN Interfaces
    /
    {{ $duplicateTo ? 'Duplicate' : ( $vli ? 'Edit' : 'Create' ) }} VLAN Interface
    ({{ $vi ? $vi->customer->getFormattedName() : $vli->virtualInterface->customer->getFormattedName() }})
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ route( 'vlan-interface@list' ) }}" title="list">
            <span class="fa fa-table-list"></span>
        </a>
        @if( $vli )
            <a class="btn btn-white" href="{{ route( 'vlan-interface@view', [ 'vli' => $vli->id ] ) }}" title="edit">
                <span class="fa fa-eye"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            @if( $duplicateTo )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-question-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            This form allows you to duplicate the selected VLAN interface from <em>{{ $vli->vlan->name }}</em> to your chosen VLAN as indicated below.
                            The IP address(es) will be created if they do not already exist (and will be checked to ensure they are not already in use). The new interface will not
                            be created until you click the <em>Save Changes</em> button below.
                        </div>
                    </div>
                </div>
            @endif

            <div id="instructions-alert" class="collapse alert alert-info mt-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-question-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <b>Instructions: </b> You are strongly advised to review <a href="https://docs.ixpmanager.org/latest/usage/interfaces/">the official documentation</a> before adding / editing interfaces
                        on a production system.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3>
                        General VLAN Settings
                    </h3>
                    <hr>
                    {!! Former::open()->method( $vli ? 'put' : 'post' )
                        ->action( $duplicateTo ?  route( 'vlan-interface@duplicate', [ 'vli' => $vli->id ] ) :
                            ( $vli ? route( 'vlan-interface@update', [ 'vli' => $vli->id ] ) : route( 'vlan-interface@store' ) ) )
                        ->customInputWidthClass( 'col-sm-6' )
                        ->customLabelWidthClass( 'col-md-3 col-sm-3 col-lg-4' )
                        ->actionButtonsCustomClass( "grey-box") !!}

                    <div class="row">
                        <div class="col-md-12 col-lg-6">
                            {!! Former::select( 'vlanid' )
                                ->label( 'VLAN' )
                                ->fromQuery( $vlans, fn ( $model ) => e( $model->name ) )
                                ->placeholder( 'Choose a VLAN' )
                                ->addClass( 'chzn-select' )
                                ->disabled( $duplicateTo ? true : false )
                                ->blockHelp( 'Pick the VLAN for this VLAN interface. IP address dropdowns will automatically populate on change.' ) !!}

                            {!! Former::checkbox( 'mcastenabled' )
                                ->label('&nbsp;')
                                ->text( 'Multicast Enabled' )
                                ->value( 1 )
                                ->blockHelp( 'Informational only unless you are using an automated provisioning system which will trigger a configuration changed based on this.' ) !!}

                            {!! Former::checkbox( 'busyhost' )
                                ->label('&nbsp;')
                                ->text( 'Busy host' )
                                ->value( 1 )
                                ->blockHelp( "This was created at INEX to quieten our monitoring systems. It is used to indicate that the " . e( config( 'ixp_fe.lang.customer.owner' ) ) . " router is unusually slow "
                                    . "to reply to ICMP echo requests and that when monitoring, the configuration should allow for warnings after a 5sec RTT rather than 1sec "
                                    . "(for example)." ) !!}

                            {!! Former::checkbox( 'ipv6enabled' )
                                ->dataIxpCheckedShows( '#ipv6-area' )
                                ->label('&nbsp;')
                                ->text( 'IPv6 Enabled' )
                                ->value( 1 )
                                ->blockHelp( 'Click to enable IPv6 and configure associated settings.' ) !!}

                            {!! Former::checkbox( 'ipv4enabled' )
                                ->dataIxpCheckedShows( '#ipv4-area' )
                                ->label('&nbsp;')
                                ->text( 'IPv4 Enabled' )
                                ->value( 1 )
                                ->blockHelp( 'Click to enable IPv4 and configure associated settings.' ) !!}

                        </div>

                        <div class="col-md-12 col-lg-6">
                            {!! Former::checkbox( 'rsclient' )
                                ->label('&nbsp;')
                                ->text( 'Route Server Client' )
                                ->value( 1 )
                                ->blockHelp( 'If checked, then IXP Manager will configure a BGP peer for this connection when <a href="https://docs.ixpmanager.org/latest/features/route-servers/">generating route server configurations</a>. '
                                    . 'It is also used in other areas to show if a member uses the route servers or not, by the Peering Manager to calculate missing '
                                    . 'BGP sessions, etc.' ) !!}

                            {!! Former::checkbox( 'irrdbfilter' )
                                ->dataIxpCheckedShows( '#div-rsmorespecifics' )
                                ->label('&nbsp;')
                                ->text( 'Apply IRRDB Filtering' )
                                ->value( 1 )
                                ->check()
                                ->blockHelp( 'If Apply IRRDB Filtering is <b>not</b> set, then the route servers will accept any prefixes advertised by the  ' . e( config( 'ixp_fe.lang.customer.one' ) )
                                    . '(note that the default templates will filter martians and apply a max prefix limit). Generally speaking this is a very bad idea '
                                    . 'and should only be used in exceptional cases. INEX never uses this setting - but demand from other IX\'s had it added. '
                                    . 'See <a href=""https://docs.ixpmanager.org/latest/features/irrdb/">the documentation</a> for more information.' ) !!}

                            <div id="div-rsmorespecifics" class="{{ old( 'irrdbfilter' ) || $vli && $vli->irrdbfilter ?: 'collapse' }}" >
                                {!! Former::checkbox( 'rsmorespecifics' )
                                    ->label('&nbsp;')
                                    ->text( 'IRRDB - Allow More Specifics?' )
                                    ->value( 1 )
                                    ->blockHelp( 'If checked, then IXP Manager will configure the route server BGP peer for this connection such that it will '
                                        . 'allow more specific prefixes than those registered in the IRRDB. See the '
                                        . '<a href="https://docs.ixpmanager.org/latest/features/route-servers/">route server configuration documentation for more details</a>.' ) !!}
                            </div>

                            @if( ViewHelper::as112UiActive() )
                                {!! Former::checkbox( 'as112client' )
                                    ->label('&nbsp;')
                                    ->text( 'AS112 Client' )
                                    ->value( 1 )
                                    ->blockHelp( 'If checked, then IXP Manager will configure a BGP peer for this connection when generating <a href="https://docs.ixpmanager.org/latest/features/as112/">AS112 router configurations</a>.' ) !!}
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div id='ipv6-area' class="col-md-12 col-lg-6 mt-4 {{ old( 'ipv6enabled' ) || $vli && $vli->ipv6enabled ?: 'collapse' }} ">
                    @include( 'interfaces/common/vli/ipv6' )
                </div>

                <div id='ipv4-area' class="col-md-12 col-lg-6 mt-4 {!! old( 'ipv4enabled' ) || Former::checkbox( 'ipv4enabled' )->getValue() ?: 'collapse' !!}">
                    @include( 'interfaces/common/vli/ipv4' )
                </div>
            </div>

            {!! Former::hidden( 'virtualinterfaceid' )
                ->id( 'viid' )
                ->value( $vli ? $vli->virtualInterface->id : $vi->id) !!}

            @if( $duplicateTo )
                {!! Former::hidden( 'vlanid' )
                    ->id( 'vlanid' )
                    ->forceValue(  $duplicateTo->id ) !!}
            @endif

            {!! Former::hidden( 'duplicate' )
                ->id( 'duplicate' )
                ->value(  $duplicateTo ? true : false ) !!}

            {!! Former::hidden( 'redirect2vi' )
                ->value( $redirect2vi ) !!}

            {!! Former::actions(
                Former::primary_submit( $duplicateTo ? 'Duplicate' : ( $vli ? 'Save Changes' : 'Create' ) )->class( "mb-2 mb-sm-0" ),
                Former::secondary_link( 'Cancel' )->id( 'cancel-btn' )->href( $vi ? route(  'virtual-interface@edit' , [ 'vi' => $vi->id ] ) :  route( 'vlan-interface@list' ) )->class( "mb-2 mb-sm-0" ),
                Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
            )->id('btn-group') !!}

            {!! Former::close() !!}
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [
        'script' => 'interfaces/vlan',
        'data'   => [
            'urls' => [ 'vlans' => url( 'admin/api/v4/vlan' ), 'used' => route( 'vlan@used-across-vlans' ) ],
        ],
    ] )
@endsection

@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Core Bundles / Edit
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/core-bundles/">
            Documentation
        </a>
        <a class="btn btn-white" href="{{ route( 'core-bundle@list' ) }}" title="list">
            <span class="fa fa-table-list"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div id="message-cb"></div>
            <div class="card">
                <div class="card-body">
                    {!! Former::open()->method( 'PUT' )
                        ->id( 'core-bundle-form' )
                        ->action( route ( 'core-bundle@update', [ 'cb' => $cb->id ] ) )
                        ->customInputWidthClass( 'col-lg-8 col-md-6 col-sm-6' )
                        ->customLabelWidthClass( 'col-lg-4 col-md-3 col-sm-4' )
                        ->actionButtonsCustomClass( "grey-box") !!}
                    <div class="d-flex">
                        <div class="me-auto">
                            <h3>
                                General Core Bundle Settings:
                            </h3>
                        </div>

                        @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\CoreBundle::class, 'logSubject') )
                            <div>
                                <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'CoreBundle' , 'model_id' => $cb->id ] ) }}">
                                    View logs
                                </a>
                            </div>
                        @endif
                    </div>

                    <hr>
                    <div class="col-lg-6 col-sm-12">
                        {!! Former::select( 'custid' )
                            ->label( e( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) )
                            ->fromQuery( $customers , fn ( $model ) => e( $model->name ) )
                            ->placeholder( ViewHelper::attr( 'Choose a ' . config( 'ixp_fe.lang.customer.one' ) ) )
                            ->addClass( 'chzn-select' )
                            ->blockHelp( "All core bundles must be associated with the internal IXP " . e( config( 'ixp_fe.lang.customer.one' ) )
                                . ". This is the " . e( config( 'ixp_fe.lang.customer.one' ) ) . " you would have creating during installation "
                                . "to represent your own IXP and where your superadmin users are associated."
                            ) !!}

                        {!! Former::text( 'description' )
                            ->label( 'Description' )
                            ->placeholder( 'Description' )
                            ->blockHelp( 'A short description of this core bundle to be used in lists of bundles for example.' ) !!}

                        {!! Former::text( 'graph_title' )
                            ->label( 'Graph Title' )
                            ->placeholder( 'Graph Title' )
                            ->blockHelp( 'The title for graphs showing traffic on this bundle.' ) !!}

                        {!! Former::select( 'type' )
                            ->label( 'Type<sup>*</sup>' )
                            ->fromQuery( \IXP\Models\CoreBundle::$TYPES , 'name' )
                            ->placeholder( 'Choose Core Bundle type' )
                            ->addClass( 'chzn-select' )
                            ->blockHelp( 'See the documentation for an explanation of types.' )
                            ->value( \IXP\Models\CoreBundle::TYPE_ECMP )
                            ->disabled( true ) !!}
                    </div>

                    <div class="col-lg-6 col-sm-12">
                        @if( $cb->typeL2LAG() )
                            {!! Former::checkbox( 'stp' )
                                ->id('stp')
                                ->label( 'STP' )
                                ->value( 1 )
                                ->inline()
                                ->class( 'mx-1' )
                                ->blockHelp( 'If spanning tree protocol (or other such as Trill) is configured on these links. Informational unless you are provisioning your switches from IXP Manager.' ) !!}
                        @endif

                        {!! Former::number( 'cost' )
                            ->label( 'Cost' )
                            ->placeholder( '10' )
                            ->min( 0 )
                            ->blockHelp( 'Cost for dynamic protocols as required for your provisioning configuration. E.g. can be the cost for STP, a metric for BGP, etc. Informational unless you are provisioning your switches from IXP Manager.' ) !!}

                        {!! Former::number( 'preference' )
                            ->label( 'Preference' )
                            ->placeholder( '10' )
                            ->min( 0 )
                            ->blockHelp( 'Preference for dynamic protocols as required for your provisioning configuration. Informational unless you are provisioning your switches from IXP Manager.' ) !!}

                        {!! Former::checkbox( 'enabled' )
                            ->id( 'enabled' )
                            ->label( 'Enabled' )
                            ->value( 1 )
                            ->class( 'mx-1' )
                            ->blockHelp( 'Will cease graphing and other IXP Manager features. Otherwise, informational unless you are provisioning your switches from IXP Manager.' ) !!}

                        @if( $cb->typeL3LAG() )
                            {!! Former::checkbox( 'bfd' )
                                ->label( 'BFD' )
                                ->value( 1 )
                                ->inline()
                                ->blockHelp( 'If the BFD protocol should be configured across the links of this bundle. Informational unless you are provisioning your switches from IXP Manager.') !!}

                            {!! Former::text( 'ipv4_subnet' )
                                ->label( 'Subnet' )
                                ->placeholder( '192.0.2.0/31' )
                                ->blockHelp( "" )
                                ->blockHelp( "The IP addressing to be configured by your provisioning scripts. The 'a side' should be given the lower IP by those scripts for consistency. Informational unless you are provisioning your switches from IXP Manager.") !!}
                        @endif

                        {!! Former::hidden( 'type' )
                            ->id( 'type')
                            ->value( $cb->type ) !!}

                        {!! Former::hidden( 'cb' )
                            ->id( 'cb')
                            ->value( $cb->id ) !!}

                    </div>

                    {!! Former::actions(
                        Former::primary_submit( 'Save Changes' )->id( 'core-bundle-submit-btn' ),
                        Former::secondary_link( 'Cancel' )->href( route( 'core-bundle@list' ) ),
                        Former::success_button( 'Help' )->id( 'help-btn' )
                    ) !!}

                    {!! Former::close() !!}
                </div>
            </div>

            @include( 'interfaces/core-bundle/edit/virtual-interfaces' )

            @include( 'interfaces/core-bundle/edit/core-link/list' )

            @include( 'interfaces/core-bundle/edit/core-link/form' )

            <!-- Delete Core Bundle area -->
            <div class="alert alert-warning mt-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div class="col-sm-12 d-flex">
                        <b class="me-auto my-auto">
                            Do you want to delete this core bundle?
                        </b>
                        <a class="btn btn-warning me-4" id="btn-delete-cb" href="{{ route( 'core-bundle@delete', [ 'cb' => $cb->id ] ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this core bundle?" data-ixp-title="Delete core bundle">
                            Delete
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'interfaces/core-bundle/js/cb-functions' )
    @include( 'interfaces/core-bundle/js/edit-wizard' )
@endsection
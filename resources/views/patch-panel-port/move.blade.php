@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Move Patch Panel Port - {{ $ppp->patchPanel->name }} :: {{ $ppp->name() }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card">
                <div class="card-body">
                    {!! Former::open()->method( 'PUT' )
                        ->action( route ( 'patch-panel-port@move', [ 'ppp'=> $ppp->id ] ) )
                        ->customInputWidthClass( 'col-lg-4 col-sm-6' )
                        ->customLabelWidthClass( 'col-lg-3 col-sm-4' )
                        ->actionButtonsCustomClass( "grey-box") !!}

                    {!! Former::text( 'name' )
                        ->label( 'Current position' )
                        ->value( $ppp->patchPanel->name . ' :: ' . $ppp->name() )
                        ->blockHelp( 'The current patch panel and port.' )
                        ->disabled( true ) !!}

                    {!! Former::select( 'patch_panel_id' )
                        ->label( 'New Patch Panel' )
                        ->placeholder( 'Choose a Patch Panel' )
                        ->fromQuery( $ppAvailable, fn ( $model ) => e( $model->name ) )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( 'The new patch panel to move this port to.' ) !!}

                    {!! Former::select( 'port_id' )
                        ->label( 'New Port' )
                        ->placeholder( 'Choose a port' )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( 'The new port to move to.' ) !!}

                    @if( $ppp->duplexSlavePorts()->exists() )
                        <div id="area_slave" class="collapse">
                            {!! Former::select( 'slave_id' )
                                ->label( 'New Slave/Duplex Port' )
                                ->placeholder( 'Choose a Duplex port' )
                                ->addClass( 'chzn-select' )
                                ->blockHelp( 'The original port is a duplex port so you must also choose the slave/partner/duplex port here.' ) !!}
                        </div>
                    @endif

                    {!! Former::hidden( 'id' )
                        ->value( $ppp->id ) !!}

                    {!! Former::hidden( 'has_duplex' )
                        ->value( $ppp->duplexSlavePorts()->exists() ) !!}

                    {!! Former::actions(
                        Former::primary_submit( 'Save Changes' )->class( "mb-2 mb-sm-0" ),
                        Former::secondary_link( 'Cancel' )->href( route ( 'patch-panel-port@list-for-patch-panel' , [ 'pp' => $ppp->patch_panel_id ] ) )->class( "mb-2 mb-sm-0" ),
                        Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
                    )->id('btn-group') !!}

                    {!! Former::close() !!}
                </div>
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'patch-panel-port/move', 'data' => [ 'id' => $ppp->id, 'isDuplex' => $ppp->duplexSlavePorts()->exists(), 'url' => url( 'admin/api/v4/patch-panel' ) ] ] )
@endsection
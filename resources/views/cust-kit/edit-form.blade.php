<div class="card col-sm-12">
    <div class="card-body">
        {!! Former::open()->method( $data['params']['isAdd'] ? 'POST' : 'PUT' )
            ->id( 'form' )
            ->action( $data['params']['isAdd'] ? route( $feParams->route_prefix . '@store' ) : route($feParams->route_prefix . '@update', [ 'id' => $data[ 'params'][ 'object']->id ] ) )
            ->customInputWidthClass( 'col-lg-4 col-md-5 col-sm-5' )
            ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
            ->actionButtonsCustomClass( "grey-box") !!}

        {!! Former::text( 'name' )
            ->label( 'Name' )
            ->blockHelp( "Descriptive name of the co-located equipment." ) !!}

        {!! Former::select( 'custid' )
            ->label( e( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) )
            ->fromQuery( $data[ 'params'][ 'custs'], fn ($model) => e( $model->name ) )
            ->placeholder( ViewHelper::attr( 'Choose a ' . config( 'ixp_fe.lang.customer.one' ) ) )
            ->addClass( 'chzn-select' ) !!}

        {!! Former::select( 'cabinetid' )
            ->label( 'Rack' )
            ->fromQuery( $data[ 'params'][ 'cabinets'], fn ($model) => e( $model->name ) )
            ->placeholder( 'Choose a rack' )
            ->addClass( 'chzn-select' ) !!}

        {!! Former::textarea( 'descr' )
            ->label( 'Description' )
            ->rows( 5 )
            ->blockHelp( 'Detailed description of the co-located equipment.' ) !!}

        {!! Former::actions(
            Former::primary_submit( $data['params']['isAdd'] ? 'Create' : 'Save Changes' )->class( "mb-2 mb-sm-0" ),
            Former::secondary_link( 'Cancel' )->href( route($feParams->route_prefix . '@list') )->class( "mb-2 mb-sm-0" ),
            Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
        ) !!}

        {!! Former::close() !!}
    </div>
</div>
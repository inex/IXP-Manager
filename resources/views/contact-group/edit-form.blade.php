<div class="card">
    <div class="card-body">
        {!! Former::open()->method( $data['params']['isAdd'] ? 'POST' : 'PUT' )
            ->id( 'form' )
            ->action( $data['params']['isAdd'] ? route( $feParams->route_prefix . '@store' ) : route($feParams->route_prefix . '@update', [ 'id' => $data[ 'params'][ 'object']->id ] ) )
            ->customInputWidthClass( 'col-sm-6 col-md-5 col-lg-4' )
            ->customLabelWidthClass( 'col-sm-3 col-md-3 col-lg-2' )
            ->actionButtonsCustomClass( "grey-box") !!}

        {!! Former::select( 'type' )
            ->id( 'type' )
            ->label( 'Group' )
            ->placeholder( 'Select a group...' )
            ->fromQuery( ViewHelper::mapToSelectOptions($data[ 'params'][ 'types' ] ) , fn( $model ) => e( $model->text ) , [ 'value' => fn( $model ) => e( $model->id ) ] )
            ->addClass( 'chzn-select' )
            ->blockHelp( "Select the contact group to add / edit the option for." ) !!}

        {!! Former::text( 'name' )
            ->label( 'Option' )
            ->blockHelp( "The option to add / edit for this contact." ) !!}

        {!! Former::text( 'description' )
            ->label( 'Description' )
            ->blockHelp( "Describe what this option means for other users." ) !!}

        {!! Former::checkbox( 'active' )
            ->label('&nbsp;')
            ->text( 'Active' )
            ->value( 1 )
            ->blockHelp( '' )
            ->check() !!}

        {!! Former::Number( 'limited_to' )
            ->label( 'Limit' )
            ->value( 0 )
            ->blockHelp( "" ) !!}

        {!! Former::actions(
            Former::primary_submit( $data['params']['isAdd'] ? 'Create' : 'Save Changes' )->class( "mb-2 mb-sm-0" ),
            Former::secondary_link( 'Cancel' )->href( route ($feParams->route_prefix . '@list' )  )->class( "mb-2 mb-sm-0" ),
            Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
        ) !!}

        {!! Former::close() !!}
    </div>
</div>
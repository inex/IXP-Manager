<div class="card col-sm-12">
    <div class="card-body">
        {!! Former::open()->method( $data['params']['isAdd'] ? 'POST' : 'PUT' )
            ->id( 'form' )
            ->action( $data['params']['isAdd'] ? route( $feParams->route_prefix . '@store' ) : route($feParams->route_prefix . '@update', [ 'id' => $data[ 'params'][ 'object']->id ] ) )
            ->customInputWidthClass( 'col-lg-4 col-md-5 col-sm-5' )
            ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
            ->actionButtonsCustomClass( "grey-box") !!}

        @if( $data['params']['isAdd'] )
            @if( config('ixp_fe.app_passwords.encryption.user_can_change') )
                {!! Former::select( 'algorithm' )
                    ->label( 'Encryption Algorithm' )
                    ->options( config( 'ixp_fe.app_passwords.encryption.available_algorithms' ) )
                    ->value( ViewHelper::attr( config( 'ixp_fe.app_passwords.encryption.default_algorithm' ) )  )
                    ->blockHelp( 'Select the hashing algorithm to use.' ) !!}
            @else
                {!! Former::hidden( 'algorithm' )->value( ViewHelper::attr( config('ixp_fe.app_passwords.encryption.default_algorithm' ) ) ) !!}
            @endif
        @endif

        {!! Former::text( 'description' )
            ->label( 'Description' )
            ->blockHelp( 'Free text description - useful to record where/how this password is used.' ) !!}
        
        @if( $data['params']['isAdd'] )
            {!! Former::date( 'expires' )
                ->label( 'Expiry Date' )
                ->required()
                ->value( now()->add( config('ixp_fe.app_passwords.max_expires_duration' ) )->format( "Y-m-d" ) )
                ->min( now()->add( "1 day" )->format( "Y-m-d" ) )
                ->max( now()->add( config('ixp_fe.app_passwords.max_expires_duration' ) )->format( "Y-m-d" ) )
                ->blockHelp( 'Required expiry date for the password. Maximum allowed duration is ' . e( config('ixp_fe.app_passwords.max_expires_duration' ) ) . '.' ) !!}
        @endif

        {!! Former::actions(
                Former::primary_submit( $data['params']['isAdd'] ? 'Create' : 'Save Changes' )->class( "mb-2 mb-sm-0" ),
                Former::secondary_link( 'Cancel' )->href( route($feParams->route_prefix . '@list') )->class( "mb-2 mb-sm-0" ),
                Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
            ) !!}

        {!! Former::close() !!}

    </div>
</div>

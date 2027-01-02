<div class="card">
    <div class="card-body">
        {!! Former::open()->method( $data['params']['isAdd'] ? 'POST' : 'PUT' )
            ->id( 'form' )
            ->action( $data['params']['isAdd'] ? route( $feParams->route_prefix . '@store' ) : route($feParams->route_prefix . '@update', [ 'id' => $data[ 'params'][ 'object']->id ] ) )
            ->customInputWidthClass( 'col-lg-4 col-sm-6' )
            ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
            ->actionButtonsCustomClass( "grey-box") !!}

        {!! Former::select( 'switchid' )
            ->label( 'Switch' )
            ->fromQuery( $data[ 'params'][ 'switches'], fn( $model ) => e( $model->name ) )
            ->placeholder( 'Choose a Switch' )
            ->addClass( 'chzn-select' )
            ->blockHelp( "The switch that this port belongs to." ) !!}

        @if( !$data[ 'params'][ 'isAdd'] )
            {!! Former::text( 'name' )
                ->label( 'Name' )
                ->blockHelp( "The port name." ) !!}
        @endif

        {!! Former::select( 'type' )
            ->label( 'Type' )
            ->fromQuery( \IXP\Models\SwitchPort::$TYPES )
            ->placeholder( 'Choose a Type' )
            ->addClass( 'chzn-select' )
            ->blockHelp( "The port type." ) !!}

        @if( !$data[ 'params'][ 'isAdd'] )
            {!! Former::checkbox( 'active' )
                ->label( '&nbsp;' )
                ->text( 'Active' )
                ->value( 1 )
                ->check()
                ->inline()
                ->blockHelp( "Is the port active?" ) !!}
        @endif

        @if( $data[ 'params'][ 'isAdd'] )
            {!! Former::number( 'numfirst' )
                ->label( 'Number of First Port' )
                ->blockHelp( "The number of the first port to add. This will be incremented by 1 for <em>Number of Ports</em> below." ) !!}

            {!! Former::number( 'numports' )
                ->label( 'Number of Ports' )
                ->blockHelp( "The number of ports to be created starting from <em>Number of First Port</em> above." ) !!}

            {!! Former::text( 'prefix' )
                ->label( 'Name in printf Format' )
                ->blockHelp( "The name of the port using printf format with a <code>%d</code> handle for the port number. For example: <code>Ethernet%d</code>." ) !!}

            {!! Former::actions(
                Former::primary_button( 'Generate' )->id( "generate-btn" ),
                Former::success_button( 'Help' )->class( 'help-btn' )
            )->class( "bg-light p-4 mt-4 shadow-sm text-center" ) !!}

            <div class="collapse col-sm-12" id="ports-area">
                <div class="card mt-4">
                    <div class="card-header">
                        <h3>The following ports will be created:</h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <template id="port-template">
                <tr>
                    <td>
                        <div class="row mb-3">
                            <label class="port-name-label col-form-label col-lg-3 col-sm-6">Name</label>
                            <div class="col-sm-6">
                                <input type="text" class="form-control port-name">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="row mb-3">
                            <label class="port-type-label col-form-label col-lg-3 col-sm-6">Type</label>
                            <div class="col-lg-5 col-sm-6">
                                <select class="chzn-select port-type">
                                    @foreach( \IXP\Models\SwitchPort::$TYPES as $index => $type )
                                        <option value="{{ $index }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </td>
                </tr>
            </template>

        @endif

        {!! Former::actions(
            Former::primary_submit( $data[ 'params'][ 'isAdd'] ? 'Create' : 'Save Changes' )->id( 'btn-submit' )->class( "mb-2 mb-sm-0"),
            Former::secondary_link( 'Cancel' )->href( route( $feParams->route_prefix.'@list') )->class( "mb-2 mb-sm-0")
        )
            ->id( "submit-area" )->class(  $data[ 'params'][ 'isAdd'] ? "collapse" : '' )->class( "mb-2 mb-sm-0") !!}

        {!! Former::close() !!}
    </div>
</div>
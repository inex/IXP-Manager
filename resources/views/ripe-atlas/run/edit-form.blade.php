<div class="card col-sm-12">
    <div class="card-body">
        {!! Former::open()->method( $data[ 'params'][ 'preAddForm'] ? 'GET' : 'POST' )
            ->id( 'form' )
            ->action( route( $data[ 'params'][ 'preAddForm'] ? $feParams->route_prefix . '@add-step-2' : $feParams->route_prefix . '@store' ) )
            ->customInputWidthClass( 'col-lg-4 col-md-5 col-sm-5' )
            ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
            ->actionButtonsCustomClass( "grey-box") !!}

        {!! Former::select( 'vlan_id' )
            ->label( 'VLAN' )
            ->fromQuery( $data[ 'params'][ 'vlans'], fn ( $model ) => e( $model->name ) )
            ->placeholder( 'Choose a VLAN' )
            ->addClass( 'chzn-select' )
            ->disabled( !$data[ 'params'][ 'preAddForm'] ) !!}

        {!! Former::select( 'protocol' )
            ->label( 'Protocol' )
            ->fromQuery( \IXP\Models\Router::$PROTOCOLS )
            ->placeholder( 'Choose a protocol' )
            ->addClass( 'chzn-select' )
            ->disabled( !$data[ 'params'][ 'preAddForm'] ) !!}

        {!! Former::select( 'scheduled_at' )
            ->label( 'Scheduled' )
            ->options( \IXP\Models\AtlasRun::$SCHEDULED_AT )
            ->placeholder( 'Choose when to run' )
            ->addClass( 'chzn-select' )
            ->disabled( !$data[ 'params'][ 'preAddForm'] ) !!}

        <div id="scheduled_at_area" class="collapse">
            {!! Former::date( 'scheduled_date' )
                ->label( 'Date' )
                ->placeholder( '' )
                ->type( "date" )
                ->blockHelp( "On what date the ATLAS run action will start" )
                ->disabled( !$data[ 'params'][ 'preAddForm'] ) !!}

            {!! Former::date( 'scheduled_time' )
                ->label( 'Time' )
                ->type( "time" )
                ->blockHelp( "At what time the ATLAS run action will start" )
                ->disabled( !$data[ 'params'][ 'preAddForm'] ) !!}
        </div>

        @if( !$data[ 'params'][ 'preAddForm'] )
            {!! Former::hidden( 'vlan_id' )
                ->value( $data[ 'params' ][ 'vlanid' ] ) !!}

            {!! Former::hidden( 'protocol' )
                ->value( $data[ 'params' ][ 'protocol' ] ) !!}

            {!! Former::hidden( 'scheduled_at' )
                ->value( $data[ 'params' ][ 'scheduled_at' ] ) !!}

            {!! Former::hidden( 'scheduled_date' )
                ->value( $data[ 'params' ][ 'scheduled_date' ] ) !!}

            {!! Former::hidden( 'scheduled_time' )
                ->value( $data[ 'params' ][ 'scheduled_time' ] ) !!}

            <table id="list-port" class="table">
                <thead class="table-light border-0">
                    <tr>
                        <th class="d-flex border-bottom-0" colspan="3">
                            <div class="tw:mr-2 tw:mt-1">
                                <input type="checkbox" name="select-all" id="select-all" value="" {{ old( 'selected_custs' ) && count( old( 'selected_custs' ) ) == count( $data[ 'params'][ 'custs'] ) ? "checked" : "" }}/>
                            </div>
                            <div class="mt-1 label-cust">
                                {{ ucfirst( config( "ixp_fe.lang.customer.many" ) ) }}
                            </div>
                        </th>
                        <th class="border-bottom-0" colspan="2"></th>
                    </tr>
                </thead>
                <tbody>
                    @if( count( $data[ 'params'][ 'custs'] ) )
                        @php
                            $count = 1;
                        @endphp
                        <tr>
                            @foreach( $data[ 'params'][ 'custs'] as $c )
                                <td>
                                    <input type="checkbox" {!! !old( 'selected_custs' ) && $count <= 10 ? "checked" : "" !!} {{ old( 'selected_custs' ) && in_array( $c[ 'id' ], old( 'selected_custs' ) ) ? "checked" : "" }} class="cust-checkbox me-2" name="selected_custs[{{ $c[ "id" ] }}]" id="custs-{{ $c[ "id" ] }}" value="{{ $c[ "id" ] }}" />

                                    <span class="label-cust cursor-pointer">
                                            {{ $c[ "name"] }}
                                        </span>
                                </td>
                                @php
                                    if( $count++ % 3 === 0 ) {
                                                                       echo "</tr><tr>";
                                                                   }
                                @endphp
                            @endforeach
                            @php
                                if( !$count % 3 === 0 ) {
                                    while( $count % 3 === 0 ) {
                                        echo '<td></td>';
                                        $count++;
                                    }
                                    echo "</tr>";
                                }
                            @endphp
                    @else
                        <tr>
                            <td colspan="6" class="text-center">
                                No matching records found
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endif

        {!! Former::actions(
            Former::primary_submit( $data['params']['isAdd'] ? 'Create' : 'Save Changes' )->class( "mb-2 mb-sm-0" ),
            Former::secondary_link( 'Cancel' )->href( route($data[ 'params'][ 'preAddForm'] ? $feParams->route_prefix . '@list' : $feParams->route_prefix . '@create' ) )->class( "mb-2 mb-sm-0" ),
            Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
        ) !!}

        {!! Former::close() !!}
    </div>
</div>
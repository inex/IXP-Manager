<div class="card">
    <div class="card-body">
        <div id="message-cl"></div>
        <h3>
            Core Links

            @if( $cb->sameSwitchForEachPIFromCL( true ) && $cb->sameSwitchForEachPIFromCL( false ) )
                <button id='btn-create-cl' type='button' class='btn-sm btn btn-white float-end' href="#" title="Add Core link">
                    <span class="fa fa-plus"></span>
                </button>
            @endif
        </h3>

        <div id="area-cl">
            {!! Former::open()->method( 'PUT' )
                ->id( 'core-link-form' )
                ->action( route( 'core-link@update', [ 'cb' => $cb->id ] ) )
                ->customInputWidthClass( 'col-sm-10' )
                ->actionButtonsCustomClass( "grey-box") !!}

            <table id="" class="table table-bordered mt-4">
                <tr class="active">
                    <td>
                        <strong>Switch A:</strong>
                        @if( $cb->sameSwitchForEachPIFromCL( true ) )
                            <span class="font-monospace">{{ $cb->switchSideX( true )->name }}</span>
                            <input type="hidden" value="{{ $cb->switchSideX( true )->id }}" id="switch-a">
                        @else
                            <span class="badge text-bg-warning">Multiple</span>
                        @endif
                    </td>
                    <td>
                        <strong>Switch B:</strong>
                        @if( $cb->sameSwitchForEachPIFromCL( false ) )
                            <span class="font-monospace">{{ $cb->switchSideX( false )->name }}</span>
                            <input type="hidden" value="{{ $cb->switchSideX( false )->id }}" id="switch-b">
                        @else
                            <span class="badge text-bg-warning">Multiple</span>
                        @endif
                    </td>
                </tr>
            </table>

            <table id="table-core-link" class="table table-bordered table-striped" width="100%" data-ixp-list="plain">
                <thead class="table-light">
                    <tr>
                        <th>
                            Number
                        </th>
                        <th>
                            Switch Port A
                        </th>
                        <th>
                            Switch Port B
                        </th>
                        <th>
                            Enabled
                        </th>
                        @if( $cb->typeECMP() )
                            <th>
                                BFD
                            </th>
                            <th>
                                Subnet
                            </th>
                        @endif
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                @php
                    $nbCl = 1;
                @endphp
                @foreach( $cb->coreLinks as $cl )
                                        <tr >
                        <td class="align-middle">
                            {{ $nbCl }}
                        </td>
                        <td class="align-middle">
                            {{ $cl->coreInterfaceSideA->physicalInterface->switchPort->name }}
                            <a class="btn btn-sm btn-white" href="{{ route('physical-interface@edit-from-core-bundle' , [ 'pi' => $cl->coreInterfaceSideA->physicalInterface->id, 'cb' => $cb->id ] ) }}">
                                <i class="fa fa-pencil"></i>
                            </a>
                        </td>
                        <td class="align-middle">
                            {{ $cl->coreInterfaceSideB->physicalInterface->switchPort->name }}
                            <a class="btn btn-sm btn-white" href="{{ route('physical-interface@edit-from-core-bundle' , [ 'pi' => $cl->coreInterfaceSideB->physicalInterface->id, 'cb' => $cb->id ] ) }}">
                                <i class="fa fa-pencil"></i>
                            </a>
                        </td>
                        <td class="align-middle">
                            {!! Former::checkbox( 'enabled-' . $cl->id )
                                ->label( '' )
                                ->value( 1 )
                                ->inline()
                                ->class( "mx-auto" )
                                ->check( $cl->enabled ? true : false ) !!}
                        </td>
                        @if( $cb->typeECMP() )
                            <td class="align-middle">
                                {!! Former::checkbox( 'bfd-' . $cl->id )
                                    ->label( '' )
                                    ->value( 1 )
                                    ->inline()
                                    ->class( "mx-auto" )
                                    ->check( $cl->bfd ? true : false ) !!}

                            </td>
                            <td class="align-middle">
                                {!! Former::text( 'subnet-' . $cl->id )
                                    ->label( '' )
                                    ->placeholder( '192.0.2.0/30' )
                                    ->value( e( $cl->ipv4_subnet ) )
                                    ->class( 'subnet-cl form-control subnet align-middle' )
                                    ->style( "padding: 0rem 1rem" ) !!}
                            </td>
                        @endif
                        <td class="align-middle">
                            @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\CoreLink::class, 'logSubject') )
                                <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'CoreLink' , 'model_id' => $cl->id ] ) }}">
                                    View logs
                                </a>
                            @endif
                            @if( $cb->coreLinks()->count() > 1 )
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn btn-white" id="btn-delete-cl-{{ $cl->id }}" href="{{ route( 'core-link@delete', [ 'cb' => $cb->id , 'cl' => $cl->id ] ) }}" title="Delete" data-ixp-confirm="Do you really want to delete this core link?" data-ixp-title="Delete core link">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @php
                        $nbCl++;
                    @endphp
                @endforeach
            </table>

            {!! Former::hidden( 'cb' )
                ->id( 'cb')
                ->value( $cb->id ) !!}

            {!! Former::actions(
                Former::primary_submit( 'Save Core links Changes' )->id( 'core-links-submit-btn' )
            ) !!}

            {!! Former::close() !!}
        </div>
    </div>
</div>
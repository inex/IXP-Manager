{{-- ************************************************************************************************************
**
** The "Physical Interfaces" table on the virtual interface add/edit page.
**
** Not a standalone template - called from interfaces/virtual/add.blade.php
**
************************************************************************************************************ --}}
<div class="row mt-4">
    <h3 class="col-md-12">
        Physical Interfaces
        <a class="btn btn-white btn-sm" id="add-pi" href="{{ route('physical-interface@create' , [ 'vi' => $vi->id ] ) }}">
            <i class="fa fa-plus"></i>
        </a>
    </h3>
    <div id="message-pi" class="col-md-12"></div>
    <div class="col-md-12" id="area-pi">
        @if( $vi->physicalInterfaces()->count() )
            @if( !$vi->sameSwitchForEachPI() )
                <div class="alert alert-warning" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-exclamation-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <b>WARNING:</b> The physical interfaces do not share the same switch. This is not supported by IXP Manager.
                        </div>
                    </div>
                </div>
            @endif

            <table id="table-pi" class="table table-striped w-100" data-ixp-list="plain">
                <thead class="table-light">
                    <tr>
                        <th>
                            Facility
                        </th>
                        <th>
                            Peering Port
                        </th>
                        @if( ViewHelper::resellerMode() && !$cb && $vi->customer->resellerObject )
                            <th>
                                Fanout Port
                            </th>
                        @endif
                        <th>
                            Speed
                        </th>
                        <th>
                            Status
                        </th>
                        @if( $cb )
                            <th>
                                Peering Port other side ( Core Bundle )
                            </th>
                        @endif
                        <th>
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $vi->physicalInterfaces as $pi )
                        <tr>
                            <td>
                                @if( $pi->switchPort->switcher->cabinet )
                                    {{ $pi->switchPort->switcher->cabinet->location->name }}
                                @endif
                            </td>
                            <td>
                                @if( $pi->switchPort->type !== \IXP\Models\SwitchPort::TYPE_FANOUT )
                                    {{ $pi->switchPort->switcher->name }} :: {{ $pi->switchPort->ifName }}
                                @elseif( $pi->peeringPhysicalInterface )
                                    <a href="{{ route( 'virtual-interface@edit' , [ 'vi' => $pi->peeringPhysicalInterface->virtualInterface->id ]) }}">
                                        {{ $pi->peeringPhysicalInterface->switchPort->switcher->name }} :: {{ $pi->peeringPhysicalInterface->switchPort->ifName }}
                                    </a>
                                @endif

                                @if( $cb )
                                    @if( ( $otherPi = $pi->otherPICoreLink() ) && $otherPi->switchPort->switchid === $pi->switchPort->switchid )
                                        <span class="badge text-bg-danger">Core interface to same switch!</span>
                                    @endif
                                @endif
                            </td>

                            @if( ViewHelper::resellerMode() && !$cb && $vi->customer->resellerObject )
                                <td>
                                    @if( $pi->switchPort->type === \IXP\Models\SwitchPort::TYPE_FANOUT )
                                        {{ $pi->switchPort->switcher->name }} :: {{ $pi->switchPort->ifName }}
                                    @elseif( $pi->fanoutPhysicalInterface )
                                        <a href="{{ route( 'virtual-interface@edit' , [ 'vi' => $pi->fanoutPhysicalInterface->virtualinterfaceid ]) }}">
                                            {{ $pi->fanoutPhysicalInterface->switchPort->switcher->name }} :: {{ $pi->fanoutPhysicalInterface->switchPort->ifName }}
                                        </a>
                                    @endif
                                </td>
                            @endif
                            <td>
                                {{ ViewHelper::scaleSpeed( $pi->configuredSpeed() ) }}
                                @if( $pi->isRateLimited() )
                                    / {{ $pi->speed() }}
                                    <span class="badge text-bg-info" data-bs-toggle="tooltip" title="Rate Limited">RL</span>
                                @endif

                                @if( $pi->autoneg )
                                    <span class="badge text-bg-success phys-int-autoneg-state" data-bs-toggle="tooltip" title="Auto-Negotiation Enabled">AN</span>
                                @else
                                    <span class="badge text-bg-danger phys-int-autoneg-state" data-bs-toggle="tooltip" title="Hard-Coded - Auto-Negotiation DISABLED">HC</span>
                                @endif
                            </td>
                            <td>
                                @include( 'interfaces/virtual/add/pi-status', [ 'pi' => $pi ] )
                            </td>
                            @if( $cb )
                                <td>
                                    @if( $otherPi )
                                        {{ $otherPi->switchPort->switcher->name }} :: {{ $pi->otherPICoreLink()->switchPort->ifName }}
                                    @endif
                                </td>
                            @endif
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" id="view-pi-{{ $pi->id }}" href="{{ route( 'physical-interface@view' , [ 'pi' => $pi->id ] ) }}" title="View">
                                        <i class="fa fa-eye"></i>
                                    </a>

                                    <a class="btn btn-white" id="edit-pi-{{ $pi->id }}" href="{{ route( 'physical-interface@edit-from-virtual-interface' , [ 'pi' => $pi->id , 'vi' => $vi->id ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>

                                    <a class="btn btn-white" id="btn-delete-pi-{{ $pi->id }}" href="{{ route( 'physical-interface@delete', [ 'pi' => $pi->id ] ) }}" title="Delete Physical Interface"
                                        @include( 'interfaces/common/confirm-delete', [ 'name' => 'Physical Interface', 'type' => $pi->switchPort->type, 'related' => ViewHelper::resellerMode() && ( $pi->peeringPhysicalInterface || $pi->fanoutPhysicalInterface ) ] )>
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @else
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-question-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        There are no physical interfaces defined for this virtual interface.
                        <a class="btn btn-white" href="{{ route('physical-interface@create' , [ 'vi' => $vi->id ] ) }}">
                            Create one now...
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
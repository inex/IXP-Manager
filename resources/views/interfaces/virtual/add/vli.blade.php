{{-- ************************************************************************************************************
**
** The "VLAN Interfaces" table on the virtual interface add/edit page.
**
** Not a standalone template - called from interfaces/virtual/add.blade.php
**
************************************************************************************************************ --}}

<div class="row mt-4">
    <h3 class="col-md-12">
        VLAN Interfaces
        <a class="btn btn-white btn-sm" id="add-vli" href="{{ route('vlan-interface@create' , [ 'vi' => $vi->id ] ) }}">
            <i class="fa fa-plus"></i>
        </a>
    </h3>
    <div id="message-vli" class="col-md-12"></div>
    <div  class="col-md-12">
        @if( $vi->vlanInterfaces()->count() )
            <table id="table-vli" class="table table-striped w-100" data-ixp-list="plain">
                <thead class="table-light">
                    <tr>
                        <th>
                            VLAN Name
                        </th>
                        <th>
                            VLAN Tag
                        </th>
                        <th>
                            Configured MAC Address(es)
                        </th>
                        <th>
                            IPv4 Address
                        </th>
                        <th>
                            IPv6 Address
                        </th>
                        <th>
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $vi->vlanInterfaces as $vli )
                                                <tr>
                            <td>
                                {{ $vli->vlan->name }}
                            </td>
                            <td>
                                {{ $vli->vlan->number }}
                            </td>
                            <td>
                                <a href="{{ route( "layer2-address@forVlanInterface" , [ 'vli' => $vli->id ] ) }} " >
                                    @if( !$vli->layer2addresses()->count() )
                                        <span class="badge text-bg-warning">(none)</span>
                                    @elseif( $vli->layer2addresses()->count()  > 1 )
                                        <span class="badge text-bg-warning">(multiple)</span>
                                    @else
                                        @php
                                            $l2a = $vli->layer2addresses;
                                        @endphp
                                        {{ $vli->layer2addresses()->first()->macFormatted( ':' ) }}
                                    @endif
                                </a>
                            </td>
                            <td>
                                @if( $vli->ipv4enabled && $vli->ipv4address )
                                    {{ $vli->ipv4address->address }}
                                @endif
                            </td>
                            <td>
                                @if( $vli->ipv6enabled && $vli->ipv6address )
                                    {{ $vli->ipv6address->address }}
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" id="view-vli-{{ $vli->id }}" href="{{ route ( 'vlan-interface@view', [ 'vli' => $vli->id ] ) }}" title="View">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a class="btn btn-white" id="edit-vli-{{ $vli->id }}" href="{{ route ( 'vlan-interface@edit-from-virtual-interface', [ 'vli' => $vli->id, 'vi' => $vi->id ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <a class="btn btn-white" id="btn-delete-vli-{{ $vli->id }}"  href="{{ route( 'vlan-interface@delete', [ 'vli' => $vli->id ] ) }}" title="Delete VLAN Interface"
                                        @include( 'interfaces/common/confirm-delete', [ 'name' => 'VLAN Interface' ] )>
                                        <i class="fa fa-trash"></i>
                                    </a>
                                    <a class="btn btn-white btn-duplicate-vli" id="btn-duplicate-vli-{{ $vli->id }}" data-object-id="{{ $vli->id }}" href="#" title="Duplicate VLAN Interface">
                                        <i class="fa fa-copy"></i>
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
                        There are no VLAN interfaces defined for this virtual interface.
                        <a class="btn btn-white" href="{{ route('vlan-interface@create' , [ 'vi' => $vi->id ] ) }}">
                            Create one now...
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
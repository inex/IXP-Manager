<div class="mt-2">
    @foreach( $interfaces[ $cust->id ] as $vli )
                <h5>
            IP Address: {!! $type === 'ipv4' ? e( $vli->ipv4address->address ) : e( $vli->ipv6address->address ) !!}

            <a class="ms-2 btn btn-white btn-sm" href="{{ route( 'virtual-interface@edit' , [ 'vi' => $vli->virtualinterfaceid ] ) }}">
                Virtual Interface
            </a>
        </h5>

        <div class="row">
            <div class="col-sm-6">
                <ul>
                    @foreach( $vli->virtualInterface->physicalInterfaces as $pi )
                        <li>
                            {{ $pi->switchport->switcher->name }} :: {{ $pi->switchport->name }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="col-sm-6">
                <ul>
                    @if( $vli->ipv4address )
                        <li>
                            <a href="{{ route( 'vlan-interface@edit' , [ 'vli' => $vli->id ] ) }}">
                                <span class="badge text-bg-{{ $vli->ipv4enabled ? 'success' : 'danger' }}">
                                    {{ $vli->ipv4address->address }}
                                </span>
                            </a>
                        </li>
                    @endif

                    @if( $vli->ipv6address )
                        <li>
                            <a href="{{ route( 'vlan-interface@edit' , [ 'vli' => $vli->id ] ) }}">
                                <span class="badge text-bg-{{ $vli->ipv6enabled ? 'success' : 'danger' }}">
                                    {{ $vli->ipv6address->address }}
                                </span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    @endforeach
</div>
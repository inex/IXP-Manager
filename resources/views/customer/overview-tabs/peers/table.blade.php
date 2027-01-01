<div class="col-sm-12 mt-4">
    <table id="peers-table" class="table peers-table table-striped w-100" data-ixp-list>
        <thead class="table-light">
            <tr>
                <th>
                    Name
                </th>
                <th>
                    ASN
                </th>
                @foreach( $peers[ 'vlan' ] as $vlan )
                    @php
                        $vlanid = $vlan['number'];
                    @endphp
                    @if( isset( $peers[ "me" ][ 'vlan_interfaces' ][ $vlanid ] ) )
                        <th data-orderable="false">
                            {{ $vlan['name'] }}
                        </th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach( $listOfCusts as  $as => $p )
                @php
                    $c = $peers[ "custs" ][ $as ];
                    $cid = $c[ "id" ];
                @endphp

                @if( $p )
                    <tr>
                        <td id="peer-name-{{ $cid }}">
                            {{ $c[ "name" ] }}
                        </td>
                        <td>
                            {{ $c[ "autsys" ] }}
                        </td>

                        @foreach( $peers[ "vlan" ] as $avlan )
                            @php
                                $vlan = $avlan['number'];
                            @endphp
                            @if( isset( $c[ $vlan ] ) )
                                <td>
                                    @foreach( $peers[ "protos" ] as $proto )
                                        @if( isset( $c[ $vlan ][ $proto ] ) )
                                            <span class="badge {{ ( $c[ $vlan ][ $proto ] )? "text-bg-success" : "text-bg-danger" }}" >
                                              IPv{{ $proto }}
                                            </span>
                                        @endif
                                    @endforeach
                                </td>
                            @elseif( isset( $peers[ "me" ][ "vlan_interfaces" ][ $vlan ] ) )
                                <td></td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>
@php
        $pvlans = $c->privateVlanDetails()
   ;
@endphp

<table class="table table-striped collapse w-100" data-ixp-list="plain">
    <thead class="table-light">
        <tr>
            <th>
                VLAN
            </th>
            <th>
                Tag
            </th>
            <th>
                Location
            </th>
            <th>
                Switch
            </th>
            <th>
                Port
            </th>
            <th>
                Speed
            </th>
            <th>
                Other Members
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach( $pvlans as $vlanid => $pv )
            @foreach( $pv[ "vlis" ] as $vli )
                @php
                    /** @var $vli \IXP\Models\VlanInterface */
                    $pis = $vli->virtualInterface->physicalInterfaces;
                    $switcher = $pis->count() ? $pis[ 0 ]->switchPort->switcher : null;
                @endphp
                <tr>
                    <td>
                        {{ $vli->vlan->name }}
                    </td>
                    <td>
                        {{ $vli->vlan->number }}
                    </td>

                    @if( $pis->count() )
                        <td>
                            {{ $switcher->cabinet->location->name }}
                        </td>
                        <td>
                            {{ $switcher->name }}
                        </td>
                    @else
                        <td></td>
                        <td></td>
                    @endif

                    <td>
                        @foreach( $pis as $p )
                            {{ $p->switchPort->name }}<br />
                        @endforeach
                    </td>
                    <td>
                        @foreach( $pis as $p )
                            {{ $p->speed }}/{{ $p->duplex }}<br />
                        @endforeach
                    </td>
                    <td>
                        @php
                            $others =  0;
                        @endphp
                        @foreach( $pv[ "members" ] as $m )
                            @if( $m->id !== $c->id )
                                <a href="{{ route( "customer@overview" , [ 'cust' => $m->id ]) }}">
                                    {{ $m->abbreviatedName }}
                                </a><br />
                                @php
                                    $others =  1;
                                @endphp
                            @endif
                        @endforeach
                        @if( !$others )
                            <em>None - single member</em>
                        @endif
                    </td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
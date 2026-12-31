<div class="mt-2">
    <h5>MAC Address: {{ $search }}</h5>
    <ul>
        @foreach( $interfaces[ $cust->id ] as $vi )
                        @foreach( $vi->physicalInterfaces as $pi )
                <li>
                    <a href="{{ route( 'virtual-interface@edit' , [ 'vi' => $vi->id ] ) }}">
                        {{ $pi->switchport->switcher->name }} :: {{ $pi->switchport->name }}
                    </a>
                </li>
            @endforeach
        @endforeach
    </ul>
</div>
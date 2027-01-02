@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
    $switch     = $s; /** @var \IXP\Models\Switcher $switch */
@endphp

@section( 'page-header-preamble' )
    Switch Configuration / Configuration
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle d-flex center-dd-caret" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! $switch ? e( $switch->infrastructureModel->name ) : e( $infra->name ?? "All Infrastructures" ) !!}
            </button>
            <div class="dropdown-menu dropdown-menu-right scrollable-dropdown">
                <a class="dropdown-item {{ $switch ? "" : ( !$infra ? "active" : "" ) }}" href="{{ route( "switch@configuration", [ "infra" => 0 ] ) }}">
                    All Infrastructures
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $infras as $i )
                    <a class="dropdown-item {{ $switch ? "active" : ( $infra && $infra->id === $i->id ? "active" : "" ) }}" href="{{ route( "switch@configuration", [ "infra" => $i->id ] ) }}">
                        {{ $i->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle d-flex center-dd-caret" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $vlan->name ?? "All VLANs" }}
            </button>

            <div class="dropdown-menu dropdown-menu-right scrollable-dropdown">
                <a class="dropdown-item {{ !$vlan ? "active" : "" }}" href="{{ route( "switch@configuration", [ "vlan" => 0 ] ) }}">
                    All VLANs
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $vlans as $vl )
                    <a class="dropdown-item {{ $vlan && $vlan->id === $vl->id ? "active" : "" }}" href="{{ route( "switch@configuration", [ "vlan" => $vl->id ] ) }}">
                        {{ $vl->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle d-flex center-dd-caret" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! $switch ? e( $switch->cabinet->location->name ) : e( $location->name ?? "All Facilities" ) !!}
            </button>
            <div class="dropdown-menu dropdown-menu-right scrollable-dropdown">
                <a class="dropdown-item {{ $switch ? "" : ( $location ?: "active" ) }}" href="{{ route( "switch@configuration", [ "location" => 0 ] ) }}">
                    All Facilities
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $locations as $l )
                    <a class="dropdown-item {{ $switch ? "active" : ( !($location && $location->id === $l->id) ?: "active" ) }}" href="{{ route( "switch@configuration", [ "location" => $l->id ] ) }}">
                        {{ $l->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle d-flex center-dd-caret" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $switch->name  ?? "All switches" }}
            </button>
            <div class="dropdown-menu dropdown-menu-right scrollable-dropdown">
                <a class="dropdown-item {{ !$switch ? "active" : "" }}" href="{{ route( "switch@configuration", [ "switch" => 0 ] ) }}">All Switch</a>
                <div class="dropdown-divider"></div>
                @foreach( $switches as $optionSwitch )
                    <a class="dropdown-item {{ $switch && $switch->id === $optionSwitch->id ? "active" : "" }}" href="{{ route( "switch@configuration", [ "switch" => $optionSwitch->id ] ) }}">
                        {{ $optionSwitch->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-white dropdown-toggle d-flex center-dd-caret" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $speed ? ViewHelper::scaleBits( $speed * 1000000, 0 ) : "All speeds" }}
            </button>
            <div class="dropdown-menu dropdown-menu-right scrollable-dropdown">
                <a class="dropdown-item {{ !$speed ? "active" : "" }}" href="{{ route( "switch@configuration", [ "speed" => 0 ] ) }}">
                  All Speed
                </a>
                <div class="dropdown-divider"></div>
                @foreach( $speeds as $optionSpeed )
                    <a class="dropdown-item {{ $speed === $optionSpeed ? "active" : "" }}" href="{{ route( "switch@configuration", [ "speed" => $optionSpeed ] ) }}">
                        {{ ViewHelper::scaleBits( $optionSpeed * 1000000, 0 ) }}
                    </a>
                @endforeach
            </div>
        </div>

        <a class="btn btn-white" href="{{ route( "switch@configuration", [ "switch" => 0, "infra" => 0, "location" => 0, "speed" => 0, 'vlan' => 0 ] ) }}">
            Clear
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            @if( $summary )
                <p>
                    {{ $summary }}
                </p>
            @endif

            <table id="list-configuration" class="table table-striped table-bordered w-100">
                <thead class="thead-dark">
                    <tr>
                        <th>
                            ID
                        </th>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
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
                            Raw Speed
                        </th>
                        <th>
                            Peering LAN
                        </th>
                        <th>
                            ASN
                        </th>
                        <th>
                            Route Server
                        </th>
                        <th>
                            IPv4</th>
                        <th>
                            IPv6
                        </th>
                        <th>
                            Status
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $config as $conf )
                        <tr>
                            <td>
                                {{ $conf[ "switchid" ] }}
                            </td>
                            <td>
                                @if( $conf[ 'custid' ] )
                                    <a href="{{ route( $isSuperUser ? 'customer@overview' : 'customer@detail' , [ 'cust' => $conf[ "custid" ] ] ) }}">
                                        {{ $conf[ 'customer' ] }}
                                    </a>
                                @endif
                            </td>
                            <td>
                                @if( $conf[ 'switchid' ] )
                                    <a href="{{ route( $isSuperUser ? 'switch@port-report' : 'switch@configuration' , [ "switch" => $conf[ "switchid" ] ] ) }}">
                                        {{ $conf[ 'switchname' ] }}
                                    </a>
                                @endif
                            </td>
                            <td>
                                {!! str_replace( ",", "<br>", e( $conf[ "ifName" ] ) ) !!}
                            </td>
                            <td>
                                @php
                                    $portSpeed = 0;
                                    $portSpeeds = explode( "," , $conf[ "rate_limit" ] ?: $conf[ "speed" ] );
                                    foreach( $portSpeeds as $optionSpeed ) {
                                        if( is_numeric( $optionSpeed ) ) {
                                            $portSpeed += $optionSpeed;
                                        }
                                    }
                                @endphp
                                {{ ViewHelper::scaleBits( $portSpeed*1000*1000, 0 ) }}
                            </td>
                            <td>
                                {{ $portSpeed }}
                            </td>
                            <td>
                                {{ $conf[ "vlan" ] }}
                            </td>
                            <td>
                                {!! ViewHelper::asNumber( $conf[ "asn" ] ) !!}
                            </td>
                            <td>
                                 {{ $conf[ "rsclient" ] ? 'Yes' : 'No' }}
                            </td>
                            <td>
                                @if( $conf['ipv4enabled'] )
                                    {!! str_replace( ",", "<br>" , e( $conf[ "ipv4address" ] ) ) !!}
                                @endif
                            </td>
                            <td>
                                @if( $conf['ipv6enabled'] )
                                    {!! str_replace( ",", "<br>" , e( $conf[ "ipv6address" ] ) ) !!}
                                @endif
                            </td>
                            <td>
                                @foreach( explode( "," , $conf[ "portstatus" ] ) as $portstatus )
                                    {{ \IXP\Models\PhysicalInterface::$STATES[ $portstatus ] ?? '' }}
                                    @if( $conf[ "rate_limit" ] )
                                        <span class="badge badge-info" data-toggle="tooltip" title="Rate Limited">RL</span>
                                    @endif
                                    <br>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $( document ).ready( function() {
            $('#list-configuration').dataTable({
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive : true,
                "columnDefs": [
                    { "targets": [ 0 ], "visible": false, "searchable": false },
                    { "targets": [ 4 ], "orderData": 5 },
                    { "targets": [ 5 ], "visible": false, "searchable": false }
                ],
                "order": [[ 1, "asc" ]],
                "iDisplayLength": 100,
                "aoColumns": [
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null
                ],
            }).show();
        });
    </script>
@endsection
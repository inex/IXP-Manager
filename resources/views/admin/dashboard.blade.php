@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Dashboard
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-12">
            {!! AlertContainer::html() !!}
            <div class="row">
                <div class="col-12 col-xl-6">
                    <div>
                        <h4>
                          Overall {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Numbers
                        </h4>

                        <table class="table table-sm table-striped shadow-sm rounded table-hover mt-4">
                            <thead>
                                <tr>
                                    <th>
                                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Type
                                    </th>
                                    <th class="text-end">
                                        Count
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="small">
                              @foreach( $stats[ "types" ] as $type )
                                  <tr>
                                      <td>
                                          {{ \IXP\Models\Customer::givenType( $type[ 'ctype' ] ) }}
                                      </td>
                                      <td class="text-end">
                                          <a href="{{ route( "customer@list", [ 'reset' => 1, 'type' => $type[ 'ctype' ], 'state' => 'active', 'current-only' => 1 ] ) }}">
                                              {{ $type[ 'cnt' ] }}
                                          </a>
                                      </td>
                                  </tr>
                              @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if( count( $stats[ "percentByVlan" ] ) > 1 )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }} by VLAN
                            </h4>

                            <p>
                                We count full and pro-bono members with at least one connected physical interface.
                            </p>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead>
                                    <tr>
                                        <th>
                                            VLAN
                                        </th>
                                        <th class="text-end">
                                            {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                                        </th>
                                        <th class="text-end">
                                            Percentage
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @foreach( $stats[ "percentByVlan" ] as $vlanStats )
                                        <tr>
                                            <td>
                                                {{ $vlanStats[ 'vlanname' ] }}
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route( "switch@configuration", [ "reset" => 1, "vlan" => $vlanStats[ 'vlanid' ] ] ) }}">
                                                    {{ $vlanStats[ 'count' ] }}
                                                </a>
                                            </td>
                                            <td class="text-end">
                                                {{ round( $vlanStats[ 'percent' ] ) }}%
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if( count( $stats[ "custsByLocation" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }} by Location
                            </h4>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead>
                                  <tr>
                                      <th>
                                          Location
                                      </th>
                                      <th class="text-end">
                                          {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                                      </th>
                                  </tr>
                                </thead>
                                <tbody class="small">
                                  @foreach( $stats[ "custsByLocation" ] as $name => $loc )
                                      <tr>
                                          <td>
                                              {{ $loc[ 'name' ] }}
                                          </td>
                                          <td class="text-end">
                                              <a href="{{ route( "switch@configuration", [ "reset" => 1, "location" => $loc[ 'id' ] ] ) }}">
                                                  {{ $loc[ 'count' ] }}
                                              </a>
                                          </td>
                                      </tr>
                                  @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if( count( $stats[ "byLocation" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Ports by Location
                            </h4>
                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead class="small">
                                    <tr>
                                        <th>
                                            Location
                                        </th>
                                        @foreach( $stats[ "speeds" ] as $speed => $count )
                                            <th class="text-end">
                                                {{ ViewHelper::scaleBits( $speed * 1000000, 0 ) }}
                                            </th>
                                        @endforeach

                                        <th class="text-end">
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @php
                                        $colcount = 0;
                                    @endphp
                                    @foreach( $stats[ "byLocation"] as $location => $speed )
                                        @php
                                            $rowcount = 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $location }}
                                            </td>
                                            @foreach( $stats[ "speeds"] as $s => $c )
                                                <td class="text-end">
                                                    @if( isset( $speed[ $s ] ) )
                                                        <a href="{{ route( "switch@configuration", [ "reset" => 1, "location" => $speed[ 'id' ], "speed" => $s ] ) }}">
                                                            {{ $speed[ $s ] }}
                                                        </a>
                                                        @php
                                                            $rowcount += $speed[ $s ];
                                                        @endphp
                                                    @else
                                                        0
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="text-end">
                                                <b>
                                                    {{ $rowcount }}
                                                </b>
                                            </td>
                                        </tr>
                                        @php
                                            $colcount = $rowcount + $colcount;
                                        @endphp
                                    @endforeach
                                    <tr>
                                        <td>
                                            <b>Totals</b>
                                        </td>
                                        @foreach( $stats[ "speeds"] as $s => $c )
                                            <td class="text-end">
                                                <b>
                                                    {{ $c }}
                                                </b>
                                            </td>
                                        @endforeach
                                        <td class="text-end">
                                            <b>
                                                {{ $colcount }}
                                            </b>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            @if( count( $stats[ "rateLimitedPorts" ] ) )
                                <p>
                                    <i>These statistics take account of rate limited / partial speed ports. See <a href="{{ route('admin@dashboard') }}#rate_limited_details">
                                            here for details</a>.
                                    </i>
                                </p>
                            @endif

                        </div>
                    @endif

                    @if( count( $stats[ "byLan" ] ) )
                        <div class="my-5">
                            <h4  class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Ports by Infrastructure
                            </h4>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead>
                                    <tr>
                                        <th>
                                            Infrastructure
                                        </th>
                                        @foreach( $stats[ "speeds"] as $speed => $count )
                                            <th class="text-end">
                                                {{ ViewHelper::scaleBits( $speed * 1000000, 0 ) }}
                                            </th>
                                        @endforeach
                                        <th class="text-end">
                                            Total
                                        </th>
                                        <th class="text-end">
                                            Connected<br>
                                            Capacity
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @php
                                        $colcount = 0;
                                    @endphp
                                    @foreach( $stats[ "byLan"] as  $inf => $spds )
                                        @php
                                            $rowcount = $rowcap = 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $inf }}
                                            </td>
                                            @foreach( $stats[ "speeds"] as $speed => $count )
                                                <td class="text-end">
                                                    @if( isset( $spds[ $speed ] ) )
                                                        <a href="{{ route( "switch@configuration", [ "reset" => 1, "infra" => $spds[ 'id' ], "speed" => $speed ] ) }}">
                                                            {{ $spds[ $speed ] }}
                                                        </a>
                                                        @php
                                                            $rowcount += $spds[ $speed ];
                                                        @endphp
                                                        @php
                                                            $rowcap = $rowcap + $spds[ $speed ] * $speed;
                                                        @endphp
                                                    @else
                                                        0
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="text-end">
                                                {{ $rowcount }}
                                            </td>
                                            <td class="text-end">
                                                {{ ViewHelper::scaleBits( $rowcap * 1000000, 2 ) }}
                                            </td>
                                        </tr>
                                        @php
                                            $colcount = $rowcount + $colcount;
                                        @endphp
                                    @endforeach

                                    <tr>
                                        <td>
                                            <b>
                                                Totals
                                            </b>
                                        </td>
                                        @php
                                            $rowcap = 0;
                                        @endphp

                                        @foreach( $stats[ "speeds"] as $k => $i )
                                            @php
                                                $rowcap = $rowcap + $i * $k;
                                            @endphp
                                            <td class="text-end">
                                                <b>
                                                    {{ $i }}
                                                </b>
                                            </td>
                                        @endforeach

                                        <td class="text-end">
                                            <b>{{ $colcount }}</b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ ViewHelper::scaleBits( $rowcap * 1000000, 3 ) }}
                                            </b>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if( count( $stats[ "usage" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Route Server Usage by VLAN
                            </h4>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead>
                                    <tr>
                                        <th>
                                            Infrastructure
                                        </th>
                                        <th class="text-end">
                                            RS Clients
                                        </th>
                                        <th class="text-end">
                                            Total
                                        </th>
                                        <th class="text-end">
                                            Percentage
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @php
                                        $rsclients = $total = 0;
                                    @endphp
                                    @foreach( $stats[ "usage"] as  $vlan )
                                        <tr>
                                            <td>
                                                {{ $vlan[ 'vlanname' ] }}
                                            </td>
                                            <td class="text-end">
                                                @php
                                                    $rsclients += $vlan[ 'rsclient_count' ];
                                                @endphp
                                                <a href="{{ route( "switch@configuration", [ "reset" => 1, "vlan" => $vlan[ 'vlanid' ], "rs-client" => 1 ] ) }}">
                                                    {{ $vlan[ 'rsclient_count' ] }}
                                                </a>
                                            </td>
                                            <td class="text-end">
                                                @php
                                                    $total += $vlan[ 'overall_count' ];
                                                @endphp
                                                {{ $vlan[ 'overall_count' ] }}
                                            </td>
                                            <td class="text-end">
                                                {{ round( ( 100.0 * $vlan[ 'rsclient_count' ] ) / $vlan[ 'overall_count' ] ) }}%
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>

                                <tfoot class="small">
                                    <tr>
                                        <td>
                                            <b>Totals</b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $rsclients }}
                                            </b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $total }}
                                            </b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $total ? round( (100.0 * $rsclients ) / $total ) : 0 }}%
                                            </b>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif

                    @if( count( $stats[ "usage" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} IPv6 Usage by VLAN
                            </h4>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead>
                                    <tr>
                                        <th>
                                            Infrastructure
                                        </th>
                                        <th class="text-end">
                                            IPv6 Enabled
                                        </th>
                                        <th class="text-end">
                                            Total
                                        </th>
                                        <th class="text-end">
                                            Percentage
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @php
                                        $ipv6 = $total = 0;
                                    @endphp
                                    @foreach( $stats[ "usage"] as  $vlan )
                                        <tr>
                                            <td>
                                                {{ $vlan[ 'vlanname' ] }}
                                            </td>
                                            <td class="text-end">
                                                @php
                                                    $ipv6 += $vlan[ 'ipv6_count' ];
                                                @endphp
                                                <a href="{{ route( "switch@configuration", [ "reset" => 1, "vlan" => $vlan[ 'vlanid' ], "ipv6-enabled" => 1 ] ) }}">
                                                    {{ $vlan[ 'ipv6_count' ] }}
                                                </a>
                                            </td>
                                            <td class="text-end">
                                                @php
                                                    $total += $vlan[ 'overall_count' ];
                                                @endphp
                                                {{ $vlan[ 'overall_count' ] }}
                                            </td>
                                            <td class="text-end">
                                                {{ round( (100.0 *  $vlan[ 'ipv6_count' ] ) / $vlan[ 'overall_count' ] ) }}%
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="small">
                                    <tr>
                                        <td>
                                            <b>
                                                Totals
                                            </b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $ipv6 }}
                                            </b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $total }}
                                            </b>
                                        </td>
                                        <td class="text-end">
                                            <b>
                                                {{ $total ? round( (100.0 * $ipv6 ) / $total ) : 0 }}%
                                            </b>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif

                    @if( count( $stats[ "byLocation" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Ports by Rack
                            </h4>

                        @foreach( $stats[ "byLocation"] as $location => $locationDetails )

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead class="small">
                                <tr>
                                    <th>
                                        {{ $location }}
                                    </th>
                                    @foreach( $stats[ "speeds" ] as $speed => $count )
                                        <th class="text-end">
                                            {{ ViewHelper::scaleBits( $speed * 1000000, 0 ) }}
                                        </th>
                                    @endforeach

                                    <th class="text-end">
                                        Total
                                    </th>
                                </tr>
                                </thead>

                                <tbody class="small">
                                @php
                                    $colcount = 0;
                                @endphp
                                @foreach( $locationDetails['cabinets'] as $cabinet => $speed )
                                    @php
                                        $rowcount = 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ $cabinet }}
                                        </td>
                                        @foreach( $stats[ "speeds"] as $s => $c )
                                            <td class="text-end">
                                                @if( isset( $speed[ $s ] ) )
                                                    {{ $speed[ $s ] }}
                                                    @php
                                                        $rowcount += $speed[ $s ];
                                                    @endphp
                                                @else
                                                    0
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="text-end">
                                            <b>
                                                {{ $rowcount }}
                                            </b>
                                        </td>
                                    </tr>
                                    @php
                                        $colcount = $rowcount + $colcount;
                                    @endphp
                                @endforeach
                                <tr>
                                    <td>
                                        <b>Totals</b>
                                    </td>
                                    @foreach( $stats[ "speeds"] as $s => $c )
                                        <td class="text-end">
                                            <a href="{{ route( "switch@configuration", [ "reset" => 1, "location" => $locationDetails[ 'id' ], "speed" => $s ] ) }}">
                                                {{ $locationDetails[$s] ?? 0 }}
                                            </a>
                                        </td>
                                    @endforeach
                                    <td class="text-end">
                                        <b>
                                            {{ $colcount }}
                                        </b>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        @endforeach
                        </div>
                    @endif

                    @if( count( $stats[ "rateLimitedPorts" ] ) )
                        <div class="my-5">
                            <h4 class="mb-4" id="rate_limited_details">
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Rate Limited / Partial Speed Ports
                            </h4>

                            <p>
                                The above statistics take account of the following rate limited ports. By <i>take account of</i> we
                                mean that if a 10Gb port is rate limited as 2Gb then the above statistics reflect it as 2 x 1Gb
                                ports and the 10Gb is ignored.
                            </p>

                            <table class="table table-sm table-hover table-striped shadow-sm rounded">
                                <thead class="small">
                                <tr>
                                    <th>
                                        Physical Port Speed
                                    </th>
                                    <th class="small">
                                        Rate Limit
                                    </th>
                                    <th class="small">
                                        Account For As
                                    </th>
                                </tr>
                                </thead>

                                <tbody class="small">
                                @foreach( $stats[ "rateLimitedPorts"] as $rateLimitedPorts => $rlp )
                                    <tr>
                                        <td>
                                            {{ ViewHelper::scaleSpeed( $rlp['physint']) }}
                                        </td>
                                        <td>
                                            {{ ViewHelper::scaleSpeed( $rlp['numports'] * $rlp['rlspeed'] ) }}
                                        </td>
                                        <td>
                                            {{ $rlp['numports'] }} x {{ ViewHelper::scaleSpeed( $rlp['rlspeed']) }}
                                        </td>
                                    </tr>
                                @endforeach

                                </tbody>
                            </table>
                        </div>
                    @endif

                </div>

                <div class="col-12 col-xl-6">
                    <div class="btn-group mb-4">
                        @foreach( $graph_periods as $period => $desc )
                            <a class="btn btn-white btn-sm {{ $graph_period === $period ? 'active' : '' }}" href="{{ route('admin@dashboard', [ 'graph_period' => $period ]) }}">
                                {{ $desc }}
                            </a>
                        @endforeach
                    </div>

                    @if( count( $graphs ) )
                        @foreach( $graphs as $id => $graph )
                            <div class="card mb-4">
                                <div class="card-header ">
                                    <h5 class="d-flex mb-0">
                                        <span class="me-auto">
                                            {{ $graph->name() }} Aggregate Traffic
                                        </span>

                                        <a class="btn btn-white btn-sm"
                                            @if( $id === 'ixp' )
                                                href="{{ route('statistics@ixp') }}"
                                            @else
                                                href="{{ route('statistics@infrastructure', [ 'infra' => $id ] ) }}"
                                            @endif
                                        >
                                            <i class="fa fa-search"></i></a>
                                    </h5>
                                </div>

                                <div class="card-body">
                                    {!! $graph->renderer()->boxLegacy() !!}
                                </div>
                            </div>
                        @endforeach
                    @else

                    <div class="card mb-4">
                        <div class="card-header ">
                            <h3 class="mb-0">
                                Configure Your Aggregate Graph(s)
                            </h3>
                        </div>
                        <div class="card-body">
                            <p>
                                Aggregate graphs have not been configured.

                                Please see <a href="https://docs.ixpmanager.org/latest/grapher/mrtg/">this documentation</a>.
                            </p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <div class="alert alert-info" role="alert">
                Dashboard statistics are cached for 1 hour (graphs for 5mins). These dashboard statistics were last cached
                {{ $stats['cached_at']->diffForHumans() }}.
                <a href="{{ route('admin@dashboard', [ 'graph_period' => $graph_period, 'refresh_cache' => 1 ]) }}">Click
                    here</a> to refresh the cache now.
            </div>
        </div>
    </div>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Statistics / Utilisation  (@php
    foreach( IXP\Services\Grapher\Graph::CATEGORIES as $cname => $cvalue ) { if( $category === $cvalue ) { echo $cname; } }
@endphp)
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/grapher/mrtg/#port-utilisation">
            Documentation
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route('statistics@members') }}">
                    Utilisation:
                </a>
                        <form action="{{ route('statistics@utilisation:post' ) }}" method="post">
                            <div class="ixp-filter">
                                    <label for="vlan">VLAN:</label>
                                    <select id="vlan" name="vlan" class="form-select">
                                        <option></option>
                                            @foreach( $vlans as $v )
                                                <option value="{{ $v->id }}" {{ $vlan && $v->id === $vlan ? 'selected' : '' }}>{{ $v->name }}</option>
                                            @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="period">Period:</label>
                                    <select id="period" class="form-select" name="period">
                                        @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $c => $d )
                                            <option value="{{ $c }}" {!! $period === $c ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="period">Day:</label>
                                    <select id="day" class="form-select" name="day">
                                        @foreach( $days as $option )
                                            <option value="{!! ViewHelper::attr( $option ) !!}" {!! $day === $option ? 'selected="selected"' : '' !!}>{{ $option }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <input type="hidden" name="metric" value="max">
                                    <input type="hidden" name="category" value="bits">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <input class="btn btn-white" type="submit" name="submit" value="Submit" />
                            </div>
                        </form>
            </div>

            @php
                $unit = match( $category ) { 'pkts', 'errs', 'discs' => 'pps', 'bytes' => 'Bytes', default => 'bps' };
            @endphp
            <table id="ixpDataTable" class="table table-striped table-bordered collapse" style="width:100%" data-ixp-list data-page-length="100" data-order='[[ 6, "desc" ]]' data-responsive="false">
                <thead class="table-light">
                    <tr>
                        <th>{{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}</th>
                        <th>Switch</th>
                        <th class="text-center">Ports</th>
                        <th class="text-center" data-ixp-unit="bps" data-ixp-decimals="1">Capacity</th>
                        <th class="text-center" data-ixp-unit="{{ $unit }}" data-ixp-decimals="1">In</th>
                        <th class="text-center" data-ixp-unit="{{ $unit }}" data-ixp-decimals="1">Out</th>
                        <th class="text-center">Utilization (%)</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $tdpis as $td )
                        <tr>
                            <td>
                                <a href="{{ route( 'customer@overview', [ 'cust' => $td[ 'cid' ] ] ) }}">
                                    {{ $td[ 'cname' ] }}
                                </a>
                            </td>
                            <td>
                                {{ $td[ 'switch' ] }}
                            </td>
                            <td class="text-center">
                                {{ $td[ 'num_ports_in_lag' ] }}
                            </td>
                            <td class="text-center">
                                {{ $td[ 'vi_speed' ] * 1000000 }}
                            </td>
                            <td class="text-center {!! $td[ 'max_in' ] < $td[ 'max_out' ] ? '' : 'fw-bold' !!}">
                                {{ $td[ 'max_in' ] }}
                            </td>
                            <td class="text-center {{ $td[ 'max_in' ] > $td[ 'max_out' ] ? '' : 'fw-bold' }}">
                                {{ $td[ 'max_out' ] }}
                            </td>
                            <td class="text-center">
                                @if( $td[ 'util' ] >= 90 )
                                    <span class="badge text-bg-danger">
                                        {{ $td[ 'util' ] }}
                                    </span>
                                @elseif( $td[ 'util' ] >= 80 )
                                    <span class="badge text-bg-warning">
                                        {{ $td[ 'util' ] }}
                                    </span>
                                @elseif( $td[ 'util' ] >= 70 )
                                    <span class="badge text-bg-info">
                                        {{ $td[ 'util' ] }}
                                    </span>
                                @else
                                    {{ $td[ 'util' ] }}
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a class="btn btn-white" href="{{ route( 'statistics@member-drilldown', [ 'type' => 'vi', 'typeid' => $td[ 'viid' ] ] ) }}" title="Graphs">
                                        <i class="fa fa-xs fa-chart-area"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if( !count( $tdpis ) )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            No records for port utilisation have been found.
                            If you have Grapher enabled with the Mrtg backend configured, then please ensure you are
                            <a href="https://docs.ixpmanager.org/latest/grapher/mrtg/#inserting-traffic-data-into-the-database-reporting-emails" target="_blank">inserting
                                traffic data into the database</a> and check the documentation via the link on the top right.
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
        Statistics /  League Table  (@php
    foreach( IXP\Services\Grapher\Graph::CATEGORIES as $cname => $cvalue ) { if( $category === $cvalue ) { echo $cname; } }
@endphp)
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route('statistics@members') }}">
                    League Table:
                </a>
                        <form action="{{ route('statistics@league-table' ) }}" method="post">
                            <div class="ixp-filter">
                                    <label for="metric">Metric:</label>
                                    <select id="metric" class="form-select" name="metric">
                                        @foreach( $metrics as $mname => $mvalue )
                                            <option value="{{ $mvalue }}" {!! e( $metric ) === $mvalue ? 'selected="selected"' : '' !!}>{{ $mname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="category">Category:</label>
                                    <select id="category" class="form-select" name="category">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORY_DESCS as $c => $d )
                                            <option value="{{ $c }}" {!! $category === $c ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="day">Day:</label>
                                    <input type="text" class="form-control" name="day" value="{{ $day->format( 'Y-m-d' ) }}" size="10" maxlength="10">
                            </div>
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <div class="ixp-filter">
                                <input class="btn btn-white" type="submit" name="submit" value="Submit" />
                            </div>
                        </form>
            </div>

            @php
                // amounts of data, or rates
                $packets = in_array( $category, [ 'pkts', 'errs', 'discs' ], true );
                $unit    = $metric === 'data' ? ( $packets ? 'p' : 'B' ) : ( $packets ? 'pps' : 'bps' );
            @endphp
            <table id="ixpDataTable" class="table table-striped table-bordered collapse" style="width:100%" data-ixp-list data-page-length="100" data-order='[[ 6, "desc" ]]' data-responsive="false">
                <thead class="table-light">
                    <tr>
                        <th></th>
                        <th></th>
                        <th colspan="3">Day</th>
                        <th colspan="3">Week</th>
                        <th colspan="3">Month</th>
                        <th colspan="3">Year</th>
                    </tr>
                    <tr>
                        <th data-visible="false"></th>
                        <th>Member</th>
                        <th data-ixp-unit="{{ $unit }}">In</th>
                        <th data-ixp-unit="{{ $unit }}">Out</th>
                        <th data-ixp-unit="{{ $unit }}">Total</th>
                        <th data-ixp-unit="{{ $unit }}">In</th>
                        <th data-ixp-unit="{{ $unit }}">Out</th>
                        <th data-ixp-unit="{{ $unit }}">Total</th>
                        <th data-ixp-unit="{{ $unit }}">In</th>
                        <th data-ixp-unit="{{ $unit }}">Out</th>
                        <th data-ixp-unit="{{ $unit }}">Total</th>
                        <th data-ixp-unit="{{ $unit }}">In</th>
                        <th data-ixp-unit="{{ $unit }}">Out</th>
                        <th data-ixp-unit="{{ $unit }}">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $trafficDaily as $td )
                        <tr>
                            <td>{{ $td['cust_id'] }}</td>
                            <td>{{ $td['name'] }} ({{ $td['autsys'] }})</td>
                            @if( $metric === 'max' )
                                <td align="right">{{ $td['day_max_in'] }}</td>
                                <td align="right">{{ $td['day_max_out'] }}</td>
                                <td align="right">{{ $td['day_max_in'] + $td['day_max_out'] }}</td>
                                <td align="right">{{ $td['week_max_in'] }}</td>
                                <td align="right">{{ $td['week_max_out'] }}</td>
                                <td align="right">{{ $td['week_max_in'] + $td['week_max_out'] }}</td>
                                <td align="right">{{ $td['month_max_in'] }}</td>
                                <td align="right">{{ $td['month_max_out'] }}</td>
                                <td align="right">{{ $td['month_max_in'] + $td['month_max_out'] }}</td>
                                <td align="right">{{ $td['year_max_in'] }}</td>
                                <td align="right">{{ $td['year_max_out'] }}</td>
                                <td align="right">{{ $td['year_max_in'] + $td['year_max_out'] }}</td>
                            @elseif( $metric === 'average' )
                                <td align="right">{{ $td['day_avg_in'] }}</td>
                                <td align="right">{{ $td['day_avg_out'] }}</td>
                                <td align="right">{{ $td['day_avg_in'] + $td['day_avg_out'] }}</td>
                                <td align="right">{{ $td['week_avg_in'] }}</td>
                                <td align="right">{{ $td['week_avg_out'] }}</td>
                                <td align="right">{{ $td['week_avg_in'] + $td['week_avg_out'] }}</td>
                                <td align="right">{{ $td['month_avg_in'] }}</td>
                                <td align="right">{{ $td['month_avg_out'] }}</td>
                                <td align="right">{{ $td['month_avg_in'] + $td['month_avg_out'] }}</td>
                                <td align="right">{{ $td['year_avg_in'] }}</td>
                                <td align="right">{{ $td['year_avg_out'] }}</td>
                                <td align="right">{{ $td['year_avg_in'] + $td['year_avg_out'] }}</td>
                            @else
                                <td align="right">{{ $td['day_tot_in'] }}</td>
                                <td align="right">{{ $td['day_tot_out'] }}</td>
                                <td align="right">{{ $td['day_tot_in'] + $td['day_tot_out'] }}</td>
                                <td align="right">{{ $td['week_tot_in'] }}</td>
                                <td align="right">{{ $td['week_tot_out'] }}</td>
                                <td align="right">{{ $td['week_tot_in'] + $td['week_tot_out'] }}</td>
                                <td align="right">{{ $td['month_tot_in'] }}</td>
                                <td align="right">{{ $td['month_tot_out'] }}</td>
                                <td align="right">{{ $td['month_tot_in'] + $td['month_tot_out'] }}</td>
                                <td align="right">{{ $td['year_tot_in'] }}</td>
                                <td align="right">{{ $td['year_tot_out'] }}</td>
                                <td align="right">{{ $td['year_tot_in'] + $td['year_tot_out'] }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if( !count( $trafficDaily ) )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            No records for found for {{ $day->format('Y-m-d') }}. This may be expected (date in future / date before records were kept / etc.).
                            However, if you have Grapher enabled with the Mrtg backend configured, then please ensure you are
                            <a href="https://docs.ixpmanager.org/latest/grapher/mrtg/#inserting-traffic-data-into-the-database-reporting-emails" target="_blank">inserting
                            traffic data into the database</a>.
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
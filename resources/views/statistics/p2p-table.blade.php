@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
        Statistics /  P2P Table
@if( Auth::user()->isSuperUser() )
    {!! $c ? '/ <a href="' . route( 'statistics@p2p-table', [ 'custid' => $c->id ] ) . '">' . e( $c->getFormattedName() ) . '</a>' : '' !!}@endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( 'statistics@p2p-table', Auth::user()->isSuperUser() && $c ? [ 'custid' => $c->id ] : [] ) }}">
                    P2P Table:
                </a>
                        <form action="{{ route('statistics@p2p-table:post' ) }}" method="post">
                            @if( !Auth::user()->isSuperUser() )
                                <input type="hidden" name="custid" value="{{ $c->id }}" />
                            @else
                                <div class="ixp-filter">
                                        <label for="metric">Customer:</label>
                                        <select id="metric" class="form-select chzn-select col-xl-7 col-lg-6" name="custid">
                                            <option value="" disabled selected><em>Select a customer...</em></option>
                                            @foreach( $customers as $id => $cust )
                                                <option value="{{ $id }}" {{ $c && $c->id == $id ? 'selected' : '' }}>{{ $cust->getFormattedName() }}</option>
                                            @endforeach
                                        </select>
                                </div>
                            @endif
                            <div class="ixp-filter">
                                    <label for="metric">Day:</label>
                                    <select id="metric" class="form-select" name="day">
                                        @foreach( $days as $option )
                                            <option value="{{ $option }}" {!! $day === $option ? 'selected="selected"' : '' !!}>{{ $option }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <div class="ixp-filter">
                                <input class="btn btn-white ms-2" type="submit" name="submit" value="Submit" />
                            </div>
                            @if( $c )
                            <div class="ixp-filter">
                                <a class="btn btn-white ms-2" href="{{ route( 'statistics@p2ps-get', [ 'customer' => $c->id ] ) }}">Legacy P2P View</a>
                            </div>
                            @endif
                        </form>
            </div>

            @if( $c )
                @if( !$c->isIPvXEnabled(4) && !$c->isIPvXEnabled(6) )
                    <div class="alert alert-info mt-4" role="alert">
                        <div class="d-flex align-items-center">
                            <div class="text-center">
                                <i class="fa fa-info-circle fa-2x"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                No virtual lan interfaces found with IPv4 <strong>or</strong> IPv6 active.
                            </div>
                        </div>
                    </div>
                @else
                    <table id="ixpDataTable" class="table table-striped table-bordered collapse" style="width:100%">
                        <thead class="table-light">
                            @if( $c->isIPvXEnabled(4) && $c->isIPvXEnabled(6) )
                            <tr>
                                <th></th>
                                <th colspan="2"></th>
                                @if( $c->isIPvXEnabled(4) && $c->isIPvXEnabled(6) )
                                <th colspan="3">Total (IPv4 + IPv6)</th>
                                @endif
                                @if( $c->isIPvXEnabled(4) )
                                <th colspan="3">IPv4</th>
                                @endif
                                @if( $c->isIPvXEnabled(6) )
                                <th colspan="3">IPv6</th>
                                @endif
                            </tr>
                            @endif
                            <tr>
                                <th></th>
                                <th>Member</th>
                                <th></th>
                                @if( $c->isIPvXEnabled(4) && $c->isIPvXEnabled(6) )
                                <th>Total</th>
                                <th>In</th>
                                <th>Out</th>
                                @endif
                                @if( $c->isIPvXEnabled(4) )
                                <th>Total</th>
                                <th>In</th>
                                <th>Out</th>
                                @endif
                                @if( $c->isIPvXEnabled(6) )
                                <th>Total</th>
                                <th>In</th>
                                <th>Out</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach( $stats as $s )
                                <tr>
                                    <td>{{ $s->peer_id }}</td>
                                    <td>{{ $s->peer->abbreviatedName }}</td>
                                    <td class="tw:text-center tw:align-middle">
                                        <a href="{{ route( "statistics@p2p-totals",
                                                ['srcCust' => $c->id,
                                                 'dstCust' => $s->peer->id,
                                                 'protocol' => $defaultChartProtocol
                                                ] ) }}">
                                            <i class="fa fa-chart-column" ></i>
                                        </a>
                                    </td>
                                    @if( $c->isIPvXEnabled(4) && $c->isIPvXEnabled(6) )
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_in  + $s->ipv6_total_in + $s->ipv4_total_out + $s->ipv6_total_out }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_in  + $s->ipv6_total_in }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_out + $s->ipv6_total_out }}</td>
                                    @endif
                                    @if( $c->isIPvXEnabled(4) )
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_in + $s->ipv4_total_out }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_in }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv4_total_out }}</td>
                                    @endif
                                    @if( $c->isIPvXEnabled(6) )
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv6_total_in + $s->ipv6_total_out }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv6_total_in }}</td>
                                    <td class="tw:slashed-zero tw:lining-nums tw:tabular-nums" align="right">{{ $s->ipv6_total_out }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endif

            @if( !count( $stats ) )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            @if( $c )
                                No records for found for {{ $day }}.

                                @if( Auth::user()->isSuperUser() )
                                    This may be expected (date in future / date before records were kept / etc.).
                                    However, if you have Grapher enabled with the sflow backend configured, then please ensure you are
                                    <a href="https://docs.ixpmanager.org/latest/grapher/mrtg/#inserting-traffic-data-into-the-database-reporting-emails" target="_blank">inserting
                                    traffic data into the database</a>.
                                @endif
                            @else
                                    <b>Please select a customer.</b>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'statistics/js/p2p-table' )
@endsection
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
            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm">
                @if( !Auth::user()->isSuperUser() )
                <a class="navbar-brand" href="{{ route('statistics@p2p-table') }}">
                @else
                <a class="navbar-brand" href="{{ route( 'statistics@p2p-table', $c ? [ 'custid' => $c->id ] : [] ) }}">
                @endif
                    P2P Table:
                </a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <form class="navbar-form navbar-left form-inline d-block d-lg-flex" action="{{ route('statistics@p2p-table:post' ) }}" method="post">

                            @if( !Auth::user()->isSuperUser() )
                                <input type="hidden" name="custid" value="{{ $c->id }}" />
                            @else
                                <li class="nav-item">
                                    <div class="nav-link d-flex ">
                                        <label for="metric" class="col-sm-4 col-lg-4">Customer:</label>
                                        <select id="metric" class="form-control chzn-select col-xl-7 col-lg-6" name="custid">
                                            <option value="" disabled selected><em>Select a customer...</em></option>
                                            @foreach( $customers as $id => $cust )
                                                <option value="{{ $id }}" {{ $c && $c->id == $id ? 'selected' : '' }}>{{ $cust->getFormattedName() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </li>
                            @endif

                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <label for="metric" class="col-sm-4 col-lg-4">Day:</label>
                                    <select id="metric" class="form-control" name="day">
                                        @foreach( $days as $option )
                                            <option value="{{ $option }}" {!! $day === $option ? 'selected="selected"' : '' !!}>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <li class="nav-item float-right">
                                <input class="btn btn-white ml-2" type="submit" name="submit" value="Submit" />
                            </li>
                            @if( $c )
                            <li class="nav-item float-right">
                                <a class="btn btn-white ml-2" href="{{ route( 'statistics@p2ps-get', [ 'customer' => $c->id ] ) }}">Legacy P2P View</a>
                            </li>
                            @endif
                        </form>
                    </ul>
                </div>
            </nav>

            @if( $c )
                @if( !$c->isIPvXEnabled(4) && !$c->isIPvXEnabled(6) )
                    <div class="alert alert-info mt-4" role="alert">
                        <div class="d-flex align-items-center">
                            <div class="text-center">
                                <i class="fa fa-info-circle fa-2x"></i>
                            </div>
                            <div class="col-sm-12">
                                No virtual lan interfaces found with IPv4 <strong>or</strong> IPv6 active.
                            </div>
                        </div>
                    </div>
                @else
                    <table id="ixpDataTable" class="table table-striped table-bordered collapse" style="width:100%">
                        <thead class="thead-dark">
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
                        <div class="col-sm-12">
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
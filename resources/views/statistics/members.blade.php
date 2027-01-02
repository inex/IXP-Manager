@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Statistics / Graphs
    @if( $graph )

        @if( !(Auth::check() && Auth::getUser()->isSuperUser() ) )
            <small>
        @endif

        (
        {!! $infra ? 'MRTG: '  . e( $infra->name ) : '' !!}
        {!! $vlan  ? 'SFlow: ' . e( $vlan->name )  : '' !!}
        /
        {{ $graph->resolveCategory( $graph->category() ) }}
        /
        {{ $graph->resolvePeriod( $graph->period() ) }}
        @if( $graph->protocol() !== IXP\Services\Grapher\Graph::PROTOCOL_ALL )
            /
            {{ $graph->resolveProtocol( $graph->protocol() ) }}
        @endif
        )

        @if( !(Auth::check() && Auth::getUser()->isSuperUser() ) )
            </small>
        @endif
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            @if( in_array( 'mrtg', config( 'grapher.backend' ), true ) )
                <div id="filter-row" class="ixp-filters">
                    <a class="ixp-filters-title" href="{{ route('statistics@members') }}">
                        MRTG:
                    </a>
                            <form method="post" action="{{ route('statistics@members' ) }}">
                                <div class="ixp-filter">
                                        <label for="selectInfra">Infrastructure:</label>
                                        <select id="selectInfra" class="form-select" name="infra">
                                            <option>All</option>
                                            @foreach( $infras as  $i )
                                                <option value="{{ $i[ 'id' ] }}" {!! $infra && $infra->id === $i[ 'id' ] ? 'selected="selected"' : '' !!}>{{ $i[ 'name' ] }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <label for="selectCategory">Category:</label>
                                        <select id="selectCategory" class="form-select" name="category">
                                            @foreach( IXP\Services\Grapher\Graph::CATEGORY_DESCS as $c => $d )
                                                <option value="{{ $c }}" {!! $r->category === $c ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <label for="selectPeriod">Period:</label>
                                        <select id="selectPeriod" class="form-select" name="period">
                                            @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $p => $d )
                                                <option value="{{ $p }}" {!! $r->period === $p ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <div class="ixp-filter">
                                    <input class="btn btn-white" type="submit" name="submit" value="Show Graphs" />
                                </div>
                            </form>
                </div>
            @endif

            @if( in_array( 'sflow', config( 'grapher.backend' ), true ) )
                <div class="ixp-filters">
                    <a class="ixp-filters-title" href="{{ route('statistics@members') }}">
                        SFlow:
                    </a>
                            <form  action="{{ route('statistics@members' ) }}" method="post">
                                <div class="ixp-filter">
                                        <label for="selectVlan">VLAN:</label>
                                        <select id="selectVlan" class="form-select" name="vlan">
                                            <option>All</option>
                                            @foreach( $vlans as $i )
                                                <option value="{{ $i[ 'id' ] }}" {!! $vlan && $vlan->id === $i[ 'id' ] ? 'selected="selected"' : '' !!}>{{ $i[ 'name' ] }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <label for="selectVlan">Protocol:</label>
                                        <select id="selectVlan" class="form-select" name="protocol">
                                            <option>All</option>
                                            @foreach( \IXP\Services\Grapher\Graph::PROTOCOL_REAL_DESCS as $p => $n )
                                                <option value="{{ $p }}" {!! $r->protocol === $p ? 'selected="selected"' : '' !!}>{{ $n }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <label for="selectCategory2">Category:</label>
                                        <select id="selectCategory2" class="form-select" name="category">
                                            @foreach( IXP\Services\Grapher\Graph::CATEGORY_DESCS as $c => $d )
                                                <option value="{{ $c }}" {!! $r->category === $c ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <label for="selectPeriod2">Period:</label>
                                        <select id="selectPeriod2" class="form-select" name="period">
                                            @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $p => $d )
                                                <option value="{{ $p }}" {!! $r->period === $p ? 'selected="selected"' : '' !!}>{{ $d }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <div class="ixp-filter">
                                  <input class="btn btn-white" type="submit" name="submit" value="Show Graphs" />
                                </div>
                            </form>
                </div>
            @endif

            @if( !sizeof( array_intersect( ['mrtg', 'sflow'], config( 'grapher.backend' ) ) ) )

                <div id="infra_reg_banner" class="alert alert-info mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center"><i class="fa fa-info-circle fa-2x "></i></div>
                        <div class="flex-grow-1 ms-3">
                            You must have either or both the MRTG and/or the sflow grapher backend configured for this functionality.
                        </div>
                    </div>
                </div>

            @endif

    @if( !$graph )
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            @if( !$infra && !$vlan )
                                Select parameters above and click <em>Show Graphs</em>.
                            @else
                                No graphs found for the requested parameters.
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="row">
                    @foreach( $graphs as $memberGraph )
                        <div id="graph-row" class="col-sm-12 col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex">
                                    <div class="me-auto">
                                        <b class="align-middle">
                                            {{ $memberGraph->customer()->getFormattedName() }}
                                        </b>
                                    </div>
                                    <div class="btn-group btn-group-sm my-auto" role="group">
                                        @if( config('grapher.backends.sflow.enabled') && isset( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS[$memberGraph->category()] ) && GrapherHelper::canAccessAllCustomerP2pGraphs() )
                                            <a class="btn btn-white" href="{{ route('statistics@p2p-table', [
                                                'custid' => $memberGraph->customer()->id ,
                                                'category' => $memberGraph->category(),
                                                'period' => $memberGraph->period(),
                                            ] ) }}">
                                                <span class="fa fa-random"></span>
                                            </a>
                                        @endif
                                        @if( GrapherHelper::canAccessAllCustomerGraphs() )
                                            <a class="btn btn-white" href="{{ route( 'statistics@member', [ $memberGraph->customer()->id ] ) }}">
                                                <span class="fa fa-search-plus"></span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="card-body">
                                    @php
                                        $memberGraph->authorise();
                                    @endphp
                                    {!! $memberGraph->renderer()->boxLegacy() !!}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
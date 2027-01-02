@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() ? Auth::getUser()->isSuperUser() : false;
@endphp

@section( 'page-header-preamble' )
    @if( Auth::check() && $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}" >
            {{ $c->getFormattedName() }}
        </a>
       /
        <a href="{{ route( 'statistics@member', [ 'cust' => $c->id ] ) }}" >
            Statistics
        </a>
        /
        Latency Graphs

    @else
        Latency Graphs
    @endif
@endsection

@section( 'page-header-postamble' )
    @if( Auth::check() && !$isSuperUser )
        <a class="btn btn-white" href="{{ route( 'statistics@member', [ 'cust' => $c->id ] ) }}">All Ports</a>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        {!! AlertContainer::html() !!}
        <div class="col-md-12">
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title">
                  Latency Graphs for {{ $vli->vlan->name }} on {{ $ip }}
                </a>
                        @if( $vli->canGraphForLatency( IXP\Services\Grapher\Graph::PROTOCOL_IPV4 ) && $vli->canGraphForLatency( IXP\Services\Grapher\Graph::PROTOCOL_IPV6 ) )
                            <form>
                                <div class="ixp-filter">
                                        <label for="select_protocol">Protocol:</label>
                                        <select id="select_protocol" name="protocol" class="form-select">
                                            @foreach( IXP\Services\Grapher\Graph::PROTOCOLS_REAL as $pvalue => $pname )
                                                @if( $vli->canGraphForLatency( $pvalue ) )
                                                    <option value="{{ $pvalue }}" {{ ( $protocol === $pvalue ) ? ' selected ' : '' }}  >
                                                        {{ IXP\Services\Grapher\Graph::PROTOCOL_DESCS[ $pvalue ] }} :: {{ $vli->getIPAddress( $pvalue )->address }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                </div>
                            </form>
                        @endif
                @if( Auth::check() && $isSuperUser )
                    <button type="button" class="btn btn-white" data-bs-toggle="modal" data-bs-target="#grapher-backend-info-modal">
                        Backend Info
                    </button>
                @endif
            </div>
        </div>

        <div class="col-md-12">
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        Latency graphs are a tool for monitoring network latency and are an invaluable asset when diagnosing some IXP issues.
                        <b>While they should never be used as a tool for monitoring IXP latency or packet loss</b> (as routers de-prioritise ICMP requests
                        and/or may not have a suitably powerful management plane), they can act as an extremely useful tool for identifying and diagnosing
                        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} issues. What we really look for here is recent changes over time.
                    </div>
                </div>
            </div>
        </div>

        @foreach( IXP\Services\Grapher\Graph\Latency::PERIODS_DESC as $scale => $name )
            <div class="col-md-12">
                <div class="card mt-4">
                    <div class="card-header">
                        <h4>Last {{ $name }}</h4>
                    </div>
                    <div class="card-body">
                        <img border="0" class="img-fluid" src="{{ $graph->setPeriod( $scale )->url() }}" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if( Auth::check() && $isSuperUser )
        <div class="modal" tabindex="-1" role="dialog" id="grapher-backend-info-modal">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Grapher Backend Information</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @foreach( $graph::PERIODS_DESC as $pvalue => $pname )
                            <h6>{{ $pname }}</h6>
                            <ul>
                                <li>
                                    Backend: {{ $graph->setPeriod( $pvalue )->backend()->name() }} <code>{{ get_class( $graph->backend() ) }}</code>
                                </li>
                                <li>
                                    Data File Path: <code>{{ $graph->dataPath() }}</code>
                                </li>
                            </ul>
                        @endforeach
                        <pre>{{ print_r( $graph->toc() ) }}</pre>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section( 'scripts' )
    @if( $vli->canGraphForLatency( IXP\Services\Grapher\Graph::PROTOCOL_IPV4 ) && $vli->canGraphForLatency( IXP\Services\Grapher\Graph::PROTOCOL_IPV6 ) )
        <script type="module">
            let base_route   = "{!! url( 'statistics/latency' ) . '/' . $vli->id !!}";
            let dd_protocol = $('#select_protocol');

            dd_protocol.change( function() {
                window.location = `${base_route}/${dd_protocol.val()}`;
            });
        </script>
    @endif
@endsection
@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() ? Auth::getUser()->isSuperUser() : false;
@endphp

@section( 'page-header-preamble' )
    @if( Auth::check() && $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $srcCustomer->id ] ) }}" >
            {{ $srcCustomer->getFormattedName() }}
        </a>
        /
        <a href="{{ route( 'statistics@member', [ 'cust' => $srcCustomer->id ] ) }}" >
            Statistics
        </a>
        /
        <a href="{{ route( 'statistics@p2p-table', [ 'custid' => $srcCustomer->id ] ) }}" >
            P2P
        </a>
        /
        Traffic Exchanged with
        <a href="{{ route( 'statistics@p2p-totals', [ 'srcCust' => $dstCustomer->id, 'dstCust' => $srcCustomer->id, 'category' => $category, 'protocol' => $protocol ] ) }}">
            {{ $dstCustomer->getFormattedName() }}
        </a>

    @else
        Peer to Peer Graphs
    @endif

@endsection

@section( 'content' )
    <div class="row">
        {!! AlertContainer::html() !!}
        <div class="col-md-12">
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@p2p-totals", ['srcCust' => $srcCustomer->id, 'dstCust' => $dstCustomer->id] ) }}">
                    Graph Options:
                </a>
                    <form>
                            <div class="ixp-filter">
                                    <label for="form-select-protocol">Protocol:</label>
                                    <select id="form-select-protocol" name="protocol" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::PROTOCOL_DESCS as $pvalue => $pname )
                                            @continue( !in_array($pvalue, $possibleProtocols) )
                                            <option value="{{ $pvalue }}" {!! $protocol !== $pvalue ?: 'selected="selected"' !!}>{{ $pname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="form-select-category" >Category:</label>
                                    <select id="form-select-category" name="category" class="form-select" >
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                    </form>
            </div>

            <div class="row">
                @foreach( IXP\Services\Grapher\Graph::PERIODS as $pvalue => $pname )
                    <div class="col-md-12 col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h3>{{ IXP\Services\Grapher\Graph::resolvePeriod( $pvalue ) }} Graph</h3>
                            </div>
                            <div class="card-body">
                                <a href="{{ route( 'statistics@p2p-per-vlan', [
                                        'srcCust' => $srcCustomer->id,
                                        'dstCust' => $dstCustomer->id,
                                        'protocol' => $protocol,
                                        'category' => $category,
                                        'period' => $pvalue] ) }}">
                                    {!! $graph->setPeriod( $pvalue )->renderer()->boxLegacy() !!}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3>Total Peer-to-Peer Traffic with {{ $dstCustomer->getFormattedName() }}</h3>
        </div>
        <div class="card-body">
            <p>
                These graphs show the <strong>total</strong> traffic exchanged between you and {{ $dstCustomer->getFormattedName() }} between the following ports:
            </p>

            <div class="row">
                <div class="col-lg-5 col-sm-12 text-center">
                    <p>Your ports</p>
                    <pre class="p-2 border text-center">@foreach( $myPorts as $portDescription )
{{ $portDescription }}<br>@endforeach
</pre>
                </div>

                <div class="col-lg-5 col-sm-12 text-center">
                    <p>Their ports:</p>
                    <pre class="p-2 border text-center">@foreach( $theirPorts as $portDescription )
{{ $portDescription }}<br>@endforeach
</pre>
                </div>
            </div>

            @if( count($possibleProtocols) > 1 )
            <p>
                You can select a particular protocol to view, or choose all to see the total traffic for all protocols.
            </p>
            @endif

            <p>
                Click any graph to view graphs of all traffic flows for each port separately.
            </p>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@p2p-totals', ['srcCust' => $srcCustomer->id, 'dstCust' => $dstCustomer->id] ) !!}";
        let sel_category = $("#form-select-category");
        let sel_protocol = $("#form-select-protocol");

        function changeGraph() {
            window.location = `${base_route}?protocol=${sel_protocol.val()}&category=${sel_category.val()}`;
        }

        sel_category.on(  'change', changeGraph );
        sel_protocol.on( 'change', changeGraph );

    </script>
@endsection
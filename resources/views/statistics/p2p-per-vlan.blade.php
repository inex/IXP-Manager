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
        <a href="{{ route( 'statistics@p2p-per-vlan', [
                'srcCust' => $dstCustomer->id,
                'dstCust' => $srcCustomer->id ,
                'period' => $period,
                'category' => $category,
                'protocol' => $protocol,
        ] ) }}">
            {{ $dstCustomer->getFormattedName() }}
        </a>

    @else
        P2P Traffic with {{ $dstCustomer->abbreviatedName }}
    @endif
@endsection

@section( 'content' )
    <div class="row">
        {!! AlertContainer::html() !!}
        <div class="col-md-12">
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@p2p-per-vlan", ['srcCust' => $srcCustomer->id, 'dstCust' => $dstCustomer->id] ) }}">
                    Graph Options:
                </a>
                    <form>
                            <div class="ixp-filter">
                                    <label for="form-select-protocol" >Protocol:</label>
                                    <select id="form-select-protocol" name="protocol" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::PROTOCOL_DESCS as $pvalue => $pname )
                                            @continue( !in_array($pvalue, $possibleProtocols) )
                                            <option value="{{ $pvalue }}" {!! $protocol !== $pvalue ?: 'selected="selected"' !!}>{{ $pname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="form-select-category" >Category:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="form-select-period" >Period:</label>
                                    <select id="form-select-period" name="period" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pvalue => $pname )
                                            <option value="{{ $pvalue }}" {!! $period !== $pvalue ?: 'selected="selected"' !!}>{{ $pname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <a class="btn btn-white ms-2" href="{{ route( 'statistics@p2p-totals', [
                                            'srcCust' => $srcCustomer->id,
                                            'dstCust' => $dstCustomer->id,
                                            'category' => $category,
                                            'protocol' => $protocol,
                                    ] ) }}">Overall Traffic</a>
                            </div>
                    </form>
            </div>

            <div class="row">
                @foreach( $graphData as $vlanGraph )
                    <div class="col-md-12 col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h4>
                                    {{ $vlanGraph['title'] }}
                                </h4>
                            </div>
                            <div class="card-body">
                                {!! $vlanGraph['graph']->renderer()->boxLegacy() !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3>Peer-to-Peer Traffic Breakdown with {{ $dstCustomer->getFormattedName() }}</h3>
        </div>
        <div class="card-body">
            <p>
                These graphs chart the traffic across each VLAN between you and {{ $dstCustomer->getFormattedName() }}.
            </p>

            @if( count($possibleProtocols) > 1 )
                <p>
                    You can select a particular protocol to view, or choose all to see the total traffic for all protocols.
                </p>
            @endif

            <p>
                You can also select a period for the charts to display.
            </p>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@p2p-per-vlan', ['srcCust' => $srcCustomer->id, 'dstCust' => $dstCustomer->id] ) !!}";
        let sel_category = $("#form-select-category");
        let sel_protocol = $("#form-select-protocol");
        let sel_period   = $("#form-select-period");

        function changeGraph() {
            window.location = `${base_route}?period=${sel_period.val()}&protocol=${sel_protocol.val()}&category=${sel_category.val()}`;
        }

        sel_category.on( 'change', changeGraph );
        sel_protocol.on( 'change', changeGraph );
        sel_period.on( 'change', changeGraph );

    </script>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    VLAN Graphs - {{ $vlan->name }} ({{ IXP\Services\Grapher\Graph::resolveProtocol( $protocol ) }})
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        VLAN graphs are based on sflow sampling. These can under/over report true traffic levels due to known issues
                        with some switching hardware. See the
                        <a href="{{ route( 'statistics@infrastructure' ) }}">infrastructure graphs</a>
                        for a more realistic representation of overall traffic.
                    </div>
                </div>
            </div>

            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@vlan" ) }}">
                    Graph Options:
                </a>
                        <form>
                            <div class="ixp-filter">
                                    <label for="form-select-vlanid">VLAN:</label>
                                    <select id="form-select-vlanid" name="vlanid" class="form-select" >
                                        @foreach( $vlans as $v )
                                            <option value="{{ $v->id }}" {!! $vlan->id !== $v->id ?: 'selected="selected"' !!}>{{ $v->name }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="form-select-protocol">Protocol:</label>
                                    <select id="form-select-protocol" name="protocol" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::PROTOCOL_REAL_DESCS as $pvalue => $pname )
                                            <option value="{{ $pvalue }}" {!! $protocol !== $pvalue ?: 'selected="selected"' !!}>{{ $pname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="form-select-category">Category:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <a class="btn btn-white" href="{{ route( 'statistics@infrastructure' ) }}">
                                Infrastructure Graphs
                            </a>
                        </form>
            </div>

            @foreach( IXP\Services\Grapher\Graph::PERIODS as $pvalue => $pname )
                <div class="col-lg-12">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                {{ IXP\Services\Grapher\Graph::resolvePeriod( $pvalue ) }} Graph
                            </h3>
                        </div>
                        <div class="card-body">
                            <img class="img-fluid" src="{{ $graph->setPeriod( $pvalue )->url() }}" />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@vlan' ) !!}";
        let sel_vlanid   = $("#form-select-vlanid");
        let sel_protocol = $("#form-select-protocol");
        let sel_category = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_vlanid.val()}/${sel_protocol.val()}/${sel_category.val()}`;
        }

        sel_vlanid.on(  'change',  changeGraph );
        sel_protocol.on( 'change', changeGraph );
        sel_category.on( 'change', changeGraph );

    </script>
@endsection
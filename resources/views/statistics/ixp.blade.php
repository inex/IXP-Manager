@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ config( 'identity.orgname' ) }} Public Traffic Statistics
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@ixp" ) }}">
                    Graph Options:
                </a>
                        <form>
                            <div class="ixp-filter">
                                    <label for="period">Category:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <a class="btn btn-white" href="{{ route( 'statistics@infrastructure' ) }}">
                                Per-Infrastructure Graphs
                            </a>
                        </form>
            </div>

            <div class="row">
                @foreach( IXP\Services\Grapher\Graph::PERIODS as $pvalue => $pname )
                    <div class="col-lg-6 col-md-12">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h3>
                                    {{ IXP\Services\Grapher\Graph::resolvePeriod( $pvalue ) }} Graph
                                </h3>
                            </div>
                            <div class="card-body">
                                {!! $graph->setPeriod( $pvalue )->renderer()->boxLegacy() !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@ixp' ) !!}";
        let sel_category = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_category.val()}`;
        }

        sel_category.on( 'change', changeGraph );
    </script>

@endsection
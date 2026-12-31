@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Infrastructure Aggregate Graphs - {{ $infra->name }} ({{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }})
@endsection

@section( 'content' )
    <div class="row">
        {!! AlertContainer::html() !!}
        <div class="col-md-12">
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@infrastructure" ) }}">
                    Graph Options:
                </a>
                        <form>
                            <div class="ixp-filter">
                                    <label for="category">Infrastructure:</label>
                                    <select id="form-select-infraid" name="infraid" class="form-select" >
                                        @foreach( $infras as $i )
                                            <option value="{{ $i->id }}" {!! $infra->id !== $i->id ?: 'selected="selected"' !!}>{{ $i->name }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="period" >Category:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <a class="btn btn-white ms-2" href="{{ route( 'statistics@ixp' ) }}">
                                Overall IXP Graphs
                            </a>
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
        let base_route   = "{!! route( 'statistics@infrastructure' ) !!}";
        let sel_infraid  = $("#form-select-infraid");
        let sel_category = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_infraid.val()}/${sel_category.val()}`;
        }

        sel_infraid.on(  'change', changeGraph );
        sel_category.on( 'change', changeGraph );

    </script>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'title' )
    Switch Aggregate Graphs - {{ $switch->name }} ({{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }})
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@switch" ) }}">
                    Graph Options:
                </a>
                        <form>
                            <div class="ixp-filter">
                                    <label for="switchid">Switch:</label>
                                    <select id="form-select-switchid" name="switchid" class="form-select">
                                        @foreach( $switches as $s )
                                            <option value="{{ $s->id }}" {!! $switch->id !== $s->id ?: 'selected="selected"' !!}>{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="category">Category:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category !== $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                        </form>
            </div>

            <div class="row">
                @foreach( IXP\Services\Grapher\Graph::PERIODS as $pvalue => $pname )
                    <div class="col-md-12 col-lg-6 mt-4">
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

    <div class="alert alert-info mb-4 tw:mt-16" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center"><i class="fa fa-info-circle fa-2x "></i></div>
            <div class="flex-grow-1 ms-3">
                Switch graphs show all traffic handled by a given switch - a measure of <em>how busy</em> a switch is.
                This includes traffic that originates, terminates and passes through a switch. More details in
                <a href="https://docs.ixpmanager.org/latest/grapher/introduction/">the documentation</a>.
            </div>
        </div>
    </div>

@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@switch' ) !!}";
        let sel_switchid = $("#form-select-switchid");
        let sel_category = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_switchid.val()}/${sel_category.val()}`;
        }

        sel_switchid.on( 'change', changeGraph );
        sel_category.on( 'change', changeGraph );

    </script>
@endsection
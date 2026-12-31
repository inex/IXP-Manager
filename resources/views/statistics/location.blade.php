@extends( 'layouts/ixpv4' )

@section( 'title' )
    Location Aggregate Graphs - {{ $location->name }} ({{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }})
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title" href="{{ route( "statistics@location" ) }}">
                    Graph Options:
                </a>
                        <form>
                            <div class="ixp-filter">
                                    <label for="locationid">Location:</label>
                                    <select id="form-select-locationid" name="locationid" class="form-select">
                                        @foreach( $locations as $s )
                                            <option value="{{ $s->id }}" {!! $location->id !== $s->id ?: 'selected="selected"' !!}>{{ $s->name }}</option>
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
                Facility graphs show traffic exchanged that originates and/or terminates in a given facility.
                It <em>does not</em> include traffic <em>passing through</em> facility. You can see inter-facility
                traffic via the Inter-Switch / PoP graphs. More details in
                <a href="https://docs.ixpmanager.org/latest/grapher/introduction/">the documentation</a>.
            </div>
        </div>
    </div>

@endsection

@section( 'scripts' )
    <script type="module">
        let base_route     = "{!! route( 'statistics@location' ) !!}";
        let sel_locationid = $("#form-select-locationid");
        let sel_category   = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_locationid.val()}/${sel_category.val()}`;
        }

        sel_locationid.on( 'change', changeGraph );
        sel_category.on( 'change', changeGraph );

    </script>
@endsection
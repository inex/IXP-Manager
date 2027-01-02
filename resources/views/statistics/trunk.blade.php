@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Trunk Graphs - {{ $graph->title() }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm">
                <a class="navbar-brand" href="{{ route( "statistics@trunk" ) }}">
                    Graph Options:
                </a>

                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <form class="navbar-form navbar-left form-inline d-block d-lg-flex">
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <label for="trunkid" class="col-sm-4 col-lg-4">Trunk:</label>
                                    <select id="form-select-trunkid" name="trunkid" class="form-control">
                                        @foreach( $graphs as $id => $name )
                                            <option value="{{ $id }}" {!! $trunkid !== $id ?: 'selected="selected"' !!}>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <label for="category" class="col-sm-4 col-lg-6">Category:</label>
                                    <select id="form-select-category" name="category" class="form-control">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $category != $cvalue ?: 'selected="selected"' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>
                        </form>
                    </ul>
                </div>
             </nav>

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
@endsection

@section( 'scripts' )
    <script type="module">
        let base_route   = "{!! route( 'statistics@trunk' ) !!}";
        let sel_trunkid  = $("#form-select-trunkid");
        let sel_category = $("#form-select-category");

        function changeGraph() {
            window.location = `${base_route}/${sel_trunkid.val()}/${sel_category.val()}`;
        }

        sel_trunkid.on(  'change', changeGraph );
        sel_category.on( 'change', changeGraph );

    </script>
@endsection

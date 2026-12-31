@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() && Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
    {{ $cb->graph_title }}
    ({{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }})
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title">
                    Core Bundle:
                </a>
                <div>
                    <form  action="{{ route( "statistics@core-bundle", [ "cb" => $cb->id ] ) }}" method="GET">
                            <div class="ixp-filter">
                                    <select id="form-select-corebundleid" name="cbid" class="form-select" >
                                        @foreach( $cbs as $cbl )
                                            <option value="{{ $cbl->id }}" {!! $cb->id !== $cbl->id ?: 'selected="selected"' !!}>
                                                {{ $cbl->graph_title }}
                                            </option>
                                        @endforeach
                                    </select>
                            </div>
                    </form>
                </div>
                <div class="float-end tw:text-gray-600">
                    {{ $cb->typeText() }},
                    {{ $cb->switchSideX( $graph->side() === 'a' )->name }} -
                    {{ $cb->switchSideX( $graph->side() !== 'a' )->name }},
                    @if( $nb = $cb->coreLinks()->count() )
                        {{ $nb }} x {{ ViewHelper::scaleBits( $cb->speedPi() * 1000000, 0 ) }}
                        = {{ ViewHelper::scaleBits( $nb * $cb->speedPi() * 1000000, 0 ) }}
                    @else
                        {{ ViewHelper::scaleBits( $cb->speedPi() * 1000000, 0 ) }}
                    @endif
                </div>
            </div>

            <div id="filter-row" class="ixp-filters">
                <a class="ixp-filters-title">
                    Graph Options:
                </a>
                        <form  action="{{ route( "statistics@core-bundle", [ "cb" => $cb->id ] ) }}" method="GET">
                            <div class="ixp-filter">
                                    <label for="category">Side:</label>
                                    <select id="form-select-side" name="category" class="form-select">
                                        @foreach( [ 'a' => 'A', 'b' => 'B' ] as $svalue => $sname )
                                            <option value="{{ $svalue }}" {{ ( $graph->side() === $svalue ) ? ' selected ' : '' }} >{{ $sname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                            <div class="ixp-filter">
                                    <label for="category">Type:</label>
                                    <select id="form-select-category" name="category" class="form-select">
                                        @foreach( $categories as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {{ ( $category === $cvalue ) ? ' selected ' : '' }} >{{ $cname }}</option>
                                        @endforeach
                                    </select>
                            </div>
                        </form>
                @if( Auth::check() && $isSuperUser )
                    <button type="button" class="btn btn-white" data-bs-toggle="modal" data-bs-target="#grapher-backend-info-modal">
                        Backend Info
                    </button>
                @endif
            </div>

            <div class="row">
                @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pvalue => $pname )
                    <div class="col-sm-12 col-lg-6 tw:mb-8">
                        <div class="card">
                            <div class="card-header d-flex">
                                <h3 class="me-auto">
                                  {{ $pname }}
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

    @if( Auth::check() && $isSuperUser )
        <div class="modal" tabindex="-1" role="dialog" id="grapher-backend-info-modal">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Grapher Backend Information</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @foreach( $graph::PERIOD_DESCS as $pvalue => $pname )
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
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="alert alert-info mb-4 tw:mt-16" role="alert">
        <div class="d-flex align-items-center">
            <div class="text-center"><i class="fa fa-info-circle fa-2x "></i></div>
            <div class="flex-grow-1 ms-3">
                Core bundle graphs shows traffic between our switches - this can between inter-switch links
                between switches within the same facility or between switches connecting facilities together.
                More details in <a href="https://docs.ixpmanager.org/latest/grapher/introduction/">the documentation</a>.
            </div>
        </div>
    </div>

@endsection

@section( 'scripts' )
    <script type="module">
        let base_route     = "{!! url( '' ) !!}/statistics/core-bundle";
        let sel_corebundle = $("#form-select-corebundleid");
        let sel_category   = $("#form-select-category");
        let sel_side       = $("#form-select-side");

        function changeGraph() {
            window.location = `${base_route}/${sel_corebundle.val()}?category=${sel_category.val()}&side=${sel_side.val()}`;
        }

        sel_corebundle.on(  'change', changeGraph );
        sel_category.on( 'change', changeGraph );
        sel_side.on( 'change', changeGraph );

    </script>

@endsection
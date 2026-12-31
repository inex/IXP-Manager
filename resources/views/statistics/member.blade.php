@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() && Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
    @if( $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}" >
            {{ $c->getFormattedName() }}
        </a>
    @else
        IXP Port Graphs :: {{ $c->getFormattedName() }}
    @endif

    / Statistics
    (
        {{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }}
        /
        {{ IXP\Services\Grapher\Graph::resolvePeriod( $period ) }}
    )
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm">
                <a class="navbar-brand">
                    Graph Options:
                </a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <form class="navbar-form navbar-left form-inline d-block d-lg-flex"  action="{{ route( "statistics@member", [ "cust" => $c->id ] ) }}" method="GET">
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <label for="category" class="col-sm-4 col-lg-4">Type:</label>
                                    <select id="category" name="category" onchange="" class="form-control">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORY_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {{ ( $category === $cvalue ) ? ' selected ' : '' }} >{{ $cname }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <label for="period" class="col-sm-4 col-lg-6">Period:</label>
                                    <select id="period" name="period" onchange="" class="form-control">
                                        <option></option>
                                        @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pvalue => $pname )
                                            <option value="{{ $pvalue }}" {{ ( $period === $pvalue ) ? ' selected ' : '' }}  >{{ $pname }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <li class="nav-item float-right ml-3">
                                <input type="submit" class="btn btn-white" value="Show Graphs">
                                @if( config('grapher.backends.sflow.enabled') && GrapherHelper::canAccessAllCustomerP2pGraphs() )
                                    <a class="btn btn-white ml-2" href="{{ route( 'statistics@p2p-table', [ 'custid' => $c->id ] ) }}">
                                        <i class="fa fa-random"></i>&nbsp;&nbsp;P2P Graphs
                                    </a>&nbsp;&nbsp;&nbsp;&nbsp;
                                @endif
                            </li>
                        </form>
                    </ul>
                </div>
            </nav>

            <div class="row">
                <div class="col-sm-12 col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex">
                            <h3 class="mr-auto">
                                Aggregate Peering Traffic
                                @if( ViewHelper::resellerMode() && $c->isReseller )
                                    <small><em>(Peering ports only)</em></small>
                                @endif
                            </h3>
                            <div class="btn-group btn-group-sm my-auto">
                                @if( config( 'grapher.backends.sflow.enabled' ) )
                                    <a class="btn btn-sm btn-white" href="{{ route( 'statistics@p2p-table', [ 'custid' => $c->id ] ) }}">
                                        <span class="fa fa-random"></span>
                                    </a>
                                @endif
                                <a class="btn btn-white" href="{{ route( "statistics@member-drilldown" , [ "typeid" => $c->id, "type" => "agg" ] ) }}/?category={{ $category }}">
                                    <i class="fa fa-search-plus"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            {!! $grapher->customer( $c )->setCategory( $category )->setPeriod( $period )->renderer()->boxLegacy() !!}
                        </div>
                    </div>
                </div>
            </div>

            @foreach( $c->virtualinterfaces as $vi )
                                <div class="card col-sm-12 mt-4 bg-light">
                    <div class="card-body row" >
                        @php
                            $pis = $vi->physicalInterfaces;
                        @endphp
                        @continue( $pis->isEmpty() )
                        @php
                            $pi = $pis[ 0 ];
                            $isLAG =  count( $pis ) > 1;
                        @endphp

                        @if( $isLAG )
                            <div class="col-sm-12 col-lg-6">
                                <div class="card mb-4">
                                    <div class="card-header d-flex">
                                        <h5 class="mr-auto">
                                            LAG on {{ $pi->switchPort->switcher->cabinet->location->name }}
                                            / {{ $pi->switchPort->switcher->name }}
                                        </h5>
                                        @if( $vi->isGraphable() )
                                            <div class="btn-group btn-group-sm my-auto">
                                                @include( 'statistics/snippets/latency-dropup', [ 'vi' => $vi ] )

                                                @if( config( 'grapher.backends.sflow.enabled' ) )
                                                    <a class="btn btn-white" href="{{ route( 'statistics@p2ps-get',
                                                            [ 'customer' => $c->id ] +
                                                            ( $vi->vlanInterfaces->isNotEmpty() ? [ 'svli' => $vi->vlanInterfaces[ 0 ]->id ] : [] )
                                                    ) }}">
                                                        <span class="fa fa-random"></span>
                                                    </a>
                                                @endif

                                                <a class="btn btn-white" href="{{ route( "statistics@member-drilldown" , [ "type" => "vi", "typeid" => $vi->id  ] ) }}/?category={{ $category }}" title="Drilldown">
                                                    <i class="fa fa-search-plus"></i>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        @if( $vi->isGraphable() )
                                            {!! $grapher->virtint( $vi )->setCategory( $category )->setPeriod( $period )->renderer()->boxLegacy() !!}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        @foreach( $pis as $idx => $pi )
                            <div class="col-sm-12 col-lg-6 mb-4 {{ ( $isLAG && $idx > 0 ) ? 'offset-lg-6 ' : '' }}">
                                <div class="card">
                                    <div class="card-header">
                                        <div class="d-flex">
                                            <div class="mr-auto">
                                                <h5>
                                                    @if( $isLAG )
                                                        {{ $pi->switchPort->switcher->name }} ::
                                                        {{ $pi->switchPort->name }} ({{ ViewHelper::scaleSpeed( $pi->configuredSpeed() ) . ( $pi->isRateLimited() ? '/' . $pi->speed() : '' ) }})
                                                    @else
                                                        {{ $pi->switchPort->switcher->cabinet->location->name }}
                                                        / {{ $pi->switchPort->switcher->name }} ({{ $pi->speed() }})
                                                    @endif
                                                </h5>
                                            </div>
                                            @if( $pi->isConnectedOrQuarantine() )
                                                <div class="btn-group btn-group-sm my-auto">
                                                    @if( !$isLAG )
                                                        @include( 'statistics/snippets/latency-dropup', [ 'vi' => $vi ] )
                                                    @endif
                                                    @if( config( 'grapher.backends.sflow.enabled' ) )
                                                        <a class="btn btn-white btn-sm" href="{{ route( 'statistics@p2ps-get',
                                                                [ 'customer' => $c->id ] +
                                                                ( $vi->vlanInterfaces->isNotEmpty() ? ['svli' => $vi->vlanInterfaces[ 0 ]->id ] : [] )
                                                        ) }}">
                                                            <span class="fa fa-random"></span>
                                                        </a>
                                                    @endif
                                                    <a class="btn btn-white btn-sm" href="{{ route( "statistics@member-drilldown" , [ "type" => "pi", "typeid" => $pi->id  ] ) }}/?category={{ $category }}">
                                                        <i class="fa fa-search-plus"></i>
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                        <small>
                                            @if( !$isLAG )
                                                {{ $pi->switchPort->name }}
                                            @endif

                                            @if( ViewHelper::resellerMode() && $c->isReseller )
                                                <br />
                                                @if( $pi->switchPort->typePeering() )
                                                Peering Port
                                                @elseif( $pi->switchPort->typeFanout() )
                                                @php
                                                    $cust = $pi->relatedInterface()->virtualInterface->customer;
                                                @endphp
                                                    Fanout Port for <a href="{{ route( 'customer@overview', [ 'cust' => $cust->id ] ) }}">
                                                    {{ $cust->abbreviatedName }}
                                                </a>
                                                @elseif( $pi->switchPort->typeReseller() )
                                                    Reseller Uplink Port
                                                @endif
                                            @endif
                                        </small>
                                    </div>
                                    <div class="card-body">
                                        @if( $pi->isConnectedOrQuarantine() )
                                            {!! $grapher->physint( $pi )->setCategory( $category )->setPeriod( $period )->renderer()->boxLegacy() !!}
                                        @else
                                            @include( 'customer/overview-tabs/ports/pi-status', [ 'pi' => $pi, 'isSuperUser' => $isSuperUser ] )
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
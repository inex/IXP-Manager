@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() ? Auth::getUser()->isSuperUser() : false;
@endphp

@section( 'page-header-preamble' )
    @if( Auth::check() && $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}" >
            {{ $c->getFormattedName() }}
        </a>
        /
        <a href="{{ route( 'statistics@member', [ 'cust' => $c->id ] ) }}" >
            Port Graphs
        </a>
        /
        Statistics Drilldown ({{ $graph->resolveMyCategory() }})
    @else
        IXP Port Graphs :: {{ $c->getFormattedName() }}
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm">
                <a class="navbar-brand" href="#">Graph Options:</a>

                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse mr-auto" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <form class="navbar-form navbar-left form-inline d-block d-lg-flex">
                            <li class="nav-item mr-2">
                                <div class="nav-link d-flex ">
                                    <label for="category" class="mr-2">Type:</label>
                                    <select id="category" name="category" onchange="this.form.submit()" class="form-control">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORY_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {!! $graph->category() === $cvalue ? 'selected="selected"' : '' !!}>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>
                            <a class="btn btn-white float-right" href="{{ route( 'statistics@member', [ 'cust' => $c->id, 'category' => $graph->category() ] ) }}">
                                All Ports
                            </a>
                        </form>
                    </ul>
                </div>
                @if( Auth::check() && $isSuperUser )
                    <button type="button" class="btn btn-white pull-right" data-toggle="modal" data-target="#grapher-backend-info-modal">
                        Backend Info
                    </button>
                @endif
            </nav>
            <h3>
                @switch( get_class( $graph ) )
                    @case( IXP\Services\Grapher\Graph\Customer::class )
                        Aggregate Statistics for All Peering Ports
                        @break
                        @case( IXP\Services\Grapher\Graph\VirtualInterface::class )
                        LAG
                        @if( $sp = $graph->virtualInterface()->switchPort() )
                            <small>
                                {{ $sp->switcher->name }}
                                @php
                                    $names = [];
                                    foreach( $graph->virtualInterface()->physicalInterfaces as $pi ){
                                        if( $sp = $pi->switchPort ){
                                            $names[] = $sp->name;
                                        }
                                    }
                                @endphp

                                [{{ implode( ', ', $names ) }}]
                            </small>
                        @endif
                        @break
                        @case( IXP\Services\Grapher\Graph\PhysicalInterface::class )
                        Port:  {{ $graph->physicalInterface()->switchport->switcher->name }} / {{ $graph->physicalInterface()->switchport->name }}

                        @if( ViewHelper::resellerMode() && $c->isReseller )
                            <br />
                            <small>
                                @if( $graph->physicalInterface()->switchport->typePeering() )
                                    Peering Port
                                @elseif( $graph->physicalInterface()->switchport->typeFanout() )
                                    Fanout Port for <a href="{{ route( 'customer@overview', [ 'cust' => $graph->physicalInterface()->relatedInterface()->virtualInterface->customer->id ] ) }}">
                                        {{ $graph->physicalInterface()->relatedInterface()->virtualInterface->customer->abbreviatedName }}
                                    </a>
                                @elseif( $graph->physicalInterface()->switchport->typeReseller() )
                                    Reseller Uplink Port
                                @endif
                            </small>
                        @endif
                        @break
                        @endswitch
            </h3>

            <div class="row">
                @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pvalue => $pname )
                    <div class="col-sm-12 col-lg-6 mt-4">
                        <div class="card">
                            <div class="card-header">
                                <h3>{{ $pname }} Graph</h3>
                            </div>
                            <div class="card-body">
                                <p>
                                    {!! $graph->setPeriod( $pvalue )->renderer()->boxLegacy() !!}
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @if( Auth::check() && $isSuperUser )
        <div class="modal" tabindex="-1" role="dialog" id="grapher-backend-info-modal">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Grapher Backend Information
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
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
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
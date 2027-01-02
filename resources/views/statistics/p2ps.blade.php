@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() ? Auth::getUser()->isSuperUser(): false;
@endphp

@section( 'page-header-preamble' )
    @if( Auth::check() && $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}" >
            {{ $c->getFormattedName() }}
        </a>
        /
        <a href="{{ route( 'statistics@member', [ 'cust' => $c->id ] ) }}" >
            Statistics
        </a>
        /
        <a href="{{ route( 'statistics@p2ps-get', [ 'customer' => $c->id ] ) }}" >
            Peer to Peer Graphs
        </a>
        ({{ $srcVli->getIPAddress( $protocol )->address ?? 'No IP' }}
            / {{ IXP\Services\Grapher\Graph::resolveCategory( $category ) }}
            / {{ IXP\Services\Grapher\Graph::resolvePeriod( $period ) }}
            / {{ IXP\Services\Grapher\Graph::resolveProtocol( $protocol ) }}
        )

    @else
        Peer to Peer Graphs :: {{ $c->getFormattedName() }}
    @endif
@endsection

@if( Auth::check() && !$isSuperUser )
    @section( 'page-header-postamble' )
        @if( GrapherHelper::canAccessAllCustomerGraphs() )
            <a class="btn btn-white" href="{{ route( 'statistics@member', [ 'cust' => $c->id ] ) }}">
                All Ports
            </a>
        @endif
    @endsection
@endif

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm">
                <div class="navbar-header">
                    <a class="navbar-brand">P2P Graphs</a>
                </div>

                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <form class="navbar-form navbar-left form-inline d-block d-lg-flex" action="{{ route( 'statistics@p2ps', [ 'customer' => $c->id ] ) }}" method="post">
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
<!--                                    <label for="select_network" class="col-sm-4 col-lg-3">Interface:</label>-->
                                    <select id="select_network" aria-label="VLAN Interface" name="svli" class="form-control">
                                        @foreach( $srcVlis as $vli )
                                                                                        <option value="{{ $vli->id }}" {{ ( $srcVli->id === $vli->id ) ? ' selected ' : '' }}  >
                                                {{ $vli->vlan->name }}
                                                :: {{ $vli->getIPAddress( $protocol )->address ?? 'No IP - VLI ID: ' . $vli->id }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            @if( $showGraphs )
                                <li class="nav-item">
                                    <div class="nav-link d-flex ">
<!--                                        <label for="select_category" class="col-sm-4 col-lg-6">Category:</label>-->
                                        <select id="select_category" aria-label="Category" name="category" class="form-control">
                                            @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                                <option value="{{ $cvalue }}" {{ ( $category === $cvalue ) ? ' selected ' : '' }}  >
                                                    {{ $cname }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </li>

                                <li class="nav-item">
                                    <div class="nav-link d-flex ">
<!--                                        <label for="select_period" class="col-sm-4 col-lg-6">Period:</label>-->
                                        <select id="select_period" aria-label="Period" name="period" class="form-control">
                                            @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pvalue => $pname )
                                                <option value="{{ $pvalue }}" {{ ( $period === $pvalue ) ? ' selected ' : '' }}  >
                                                    {{ $pname }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </li>
                            @endif
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
<!--                                    <label for="select_protocol" class="col-sm-4 col-lg-6">Protocol:</label>-->
                                    <select id="select_protocol" aria-label="Protocol" name="protocol" class="form-control">
                                        @foreach( IXP\Services\Grapher\Graph::PROTOCOL_REAL_DESCS as $pvalue => $pname )
                                            @if( $srcVli->vlan->private || $srcVli->ipvxEnabled( $pvalue ) )
                                                <option value="{{ $pvalue }}" {{ ( $protocol === $pvalue ) ? ' selected ' : '' }}  >
                                                    {{ $pname }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </li>
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <select id="select_show_graphs" aria-label="Graphs toggle" name="show_graphs" class="form-control">
                                        <option value="show" {{ $showGraphs ? ' selected ' : '' }}  >Show Graphs</option>
                                        <option value="hide" {{ !$showGraphs ? ' selected ' : '' }}  >Hide Graphs</option>
                                    </select>
                                </div>
                            </li>
                            <li class="nav-item">
                                <div class="nav-link d-flex ">
                                    <select id="select_order_by" aria-label="Order By" name="order_by" class="form-control">
                                        <option value="traffic" {{ ( $orderBy === 'traffic' ) ? ' selected ' : '' }}  >Order by Traffic</option>
                                        <option value="name"    {{ ( $orderBy !== 'traffic' ) ? ' selected ' : '' }}  >Order by Name</option>
                                    </select>
                                </div>
                            </li>
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <div class="float-right">
                                <input class="btn btn-white  mr-2" type="submit" name="submit" value="Submit" />
                            </div>
                            <div class="float-right">
                                <a class="btn btn-white mr-2" href="{{ route( 'statistics@p2p-table', [ 'custid' => $c->id ] ) }}">Table</a>
                            </div>
                        </ul>
                    </form>
                </div>
            </nav>
        </div>
    </div>

    @php
        foreach( $dstVlis as $id => $dvli ) {
            if( !$srcVli->vlan->private && !$dvli->ipvxEnabled( $protocol ) ) {
                unset( $dstVlis[ $id ] );
            }
        }

        $cnt = 0;
        $total = count( $dstVlis );
        $firstColComplete = false;
    @endphp

    @if( !$showGraphs )
        <div class="row">

            @if( $orderBy === 'traffic' )
                <div class="alert alert-info mt-4 ml-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="mr-4 text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div>
                            <p>
                                If available, the volume of traffic shown below is yesterday's total across all possible peering sessions and protocols in both directions.
                            </p>
                        </div>
                    </div>
                </div>

            @endif

            <div class="col-md-6">
                <ol>
                    @foreach( $dstVlis as $dvli )
                        <li>
                            <a href="{{ route( 'statistics@p2p-get', [ 'srcVli' => $srcVli->id, 'dstVli' => $dvli->id, 'category' => $category, 'period' => $period, 'protocol' => $protocol ] ) }}">
                                {{ $dvli->virtualInterface->customer->getFormattedName() }}
                            </a>
                            @if( $orderBy === 'traffic' && $dvli->total_traffic )
                                <span class="tw:tabular-nums">({{ \IXP\IXP::scaleBytes( $dvli->total_traffic, 1 ) }})</span>
                            @endif
                        </li>

                        @php
                            $cnt++;
                        @endphp
                        @if( !$firstColComplete && $cnt > ( $total / 2 ) )
                            </ol>
                            </div>
                            <div class="col-md-6">
                            <ol start="{{ $cnt+1 }}">
                            @php
                                $firstColComplete = true;
                            @endphp
                        @endif

                    @endforeach
                </ol>
            </div>
        </div>

    @else
        <div class="row">
            @foreach( $dstVlis as $dvli )
                <div class="col-md-12 col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4>
                                {{ $dvli->virtualInterface->customer->getFormattedName() }} :: {{ $dvli->getIPAddress( $protocol ) ? $dvli->getIPAddress( $protocol )->address : 'No IP' }}
                            </h4>
                        </div>
                        <div class="card-body">
                            <a href="{{ route( 'statistics@p2p-get', [ 'srcVli' => $srcVli->id, 'dstVli' => $dvli->id, 'category' => $category, 'period' => $period, 'protocol' => $protocol] ) }}">
                                <img class="img-fluid" src="{{ $graph->setDestinationVlanInterface( $dvli, false )->setType('png')->url() }}">
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@section( 'scripts' )
    @include( 'statistics/js/p2p' )
@endsection
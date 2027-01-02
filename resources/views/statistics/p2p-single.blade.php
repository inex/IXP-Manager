@extends( 'layouts/ixpv4' )

@php
    // helpers:
    $isSuperUser = Auth::check() ? Auth::getUser()->isSuperUser() : false;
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
        <a href="{{ route( 'statistics@p2p-table', [ 'custid' => $c->id ] ) }}" >
            Peer to Peer Graphs
        </a>
        /
        Traffic Exchanged with
            <a href="{{ route( 'statistics@p2p-get', [ 'srcVli' => $dstVli->id, 'dstVli' => $srcVli->id, 'category' => $category, 'period' => $period, 'protocol' => $protocol ] ) }}">
                {{ $dstVli->virtualInterface->customer->getFormattedName() }}
        </a>
    @else
        Peer to Peer Graphs :: {{ $c->getFormattedName() }}
    @endif
@endsection

@if( Auth::check() && !$isSuperUser )
    @section( 'page-header-postamble' )
        <a class="btn btn-white btn-sm" href="{{ route( 'statistics@p2ps-get', [ 'customer' => $c->id ] ) }}">P2P Overview</a>
    @endsection
@endif

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <h3>
                Traffic exchanged between {{ $srcVli->virtualInterface->customer->abbreviatedName }} ({{ $srcVli->getIPAddress( $protocol )->address ?? 'No IP' }})
                &amp; {{ $dstVli->virtualInterface->customer->abbreviatedName }} ({{ $dstVli->getIPAddress( $protocol )->address ?? 'No IP' }})
            </h3>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <nav id="filter-row" class="navbar navbar-expand-lg navbar-light bg-light mb-4 shadow-sm mt-4">
                <a class="navbar-brand">P2P Graphs</a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <form class="navbar-form navbar-left form-inline d-block d-lg-flex" action="{{ route( 'statistics@p2p-post' ) }}" method="post">
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <div class="nav-link d-flex">
                                    <label for="select_network" class="col-sm-4 col-lg-3">Interface:</label>
                                    <select id="select_network" name="svli" class="form-control">
                                        @foreach( $srcVlis as $id => $vli )
                                            <option value="{{ $id }}" {{ ( $srcVli->id === $vli->id ) ? ' selected ' : '' }}  >
                                                {{ $vli->vlan->name }}
                                                    :: {{ $vli->getIPAddress( $protocol )->address ?? 'No IP - VLI ID: ' . $vli->id }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <li class="nav-item">
                                <div class="nav-link d-flex">
                                    <label for="select_category" class="col-sm-4 col-lg-6">Category:</label>
                                    <select id="select_category" name="category" class="form-control">
                                        @foreach( IXP\Services\Grapher\Graph::CATEGORIES_BITS_PKTS_DESCS as $cvalue => $cname )
                                            <option value="{{ $cvalue }}" {{ ( $category === $cvalue ) ? ' selected ' : '' }}  >
                                                {{ $cname }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>

                            <li class="nav-item">
                                <div class="nav-link d-flex">
                                    <label for="select_protocol" class="col-sm-4 col-lg-6">Protocol:</label>
                                    <select id="select_protocol" name="protocol" class="form-control">
                                        @foreach( $possibleProtocols as $pvalue => $pname )
                                            <option value="{{ $pvalue }}" {{ ( $protocol === $pvalue ) ? ' selected ' : '' }}  >
                                                {{ $pname }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </li>
                            <input type="hidden" name="dvli" value="{{ $dstVli->id }}">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input class="btn btn-white float-right" type="submit" name="submit" value="Submit" />
                        </ul>
                    </form>
                </div>
            </nav>
        </div>
    </div>

    <div class="row">
        @foreach( IXP\Services\Grapher\Graph::PERIOD_DESCS as $pid => $pname )
            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-6 mt-4">
                <div class="card">
                    <div class="card-header">
                        <h3>{{ $pname }}</h3>
                    </div>
                    <div class="card-body">
                        <p>
                            @php
                                $graph->setDestinationVlanInterface( $dstVli, false )->setType( 'png' )->setPeriod( $pid );
                                $graph->authorise();
                            @endphp
                            <img class="img-responsive" src="{{ $graph->url() }}">
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

@section( 'scripts' )
    @include( 'statistics/js/p2p' )
@endsection
@php
    // discover latency graph details
    $latencyGraphs = [];
    foreach( $vi->vlanInterfaces as $vli ) {
        foreach( IXP\Services\Grapher\Graph::PROTOCOLS_REAL as $p ) {
            if( $vli->canGraphForLatency( $p ) ) {
                $latencyGraph = Grapher::latency( $vli )->setProtocol( $p );
                if( Grapher::backendsForGraph( $latencyGraph ) ) {
                    $latencyGraphs[] = $latencyGraph;
                }
            }
        }
    }
@endphp

@if( count( $latencyGraphs ) )
    @if( GrapherHelper::canAccessAllCustomerLatencyGraphs() || ( Auth::check() && Auth::getUser()->custid === $vi->customer->id ) )
        <div class="btn-group btn-group-sm dropup">
            <button type="button" class="btn btn-white btn-sm dropdown-toggle d-flex" data-bs-toggle="dropdown" title="Latency Graphs"  aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-clock"></i>
            </button>

            <ul class="dropdown-menu">
                <h5 class="dropdown-header">Latency Graphs - Targets</h5>
                <div class="dropdown-divider"></div>
                @foreach( $latencyGraphs as $latencyGraph )
                    <a class="dropdown-item" href="{{ route( 'statistics@latency', [ 'vli' => $latencyGraph->vli()->id, 'protocol' => $latencyGraph->protocol() ] ) }}">
                        {{ $latencyGraph->vli()->getIPAddress( $latencyGraph->protocol() )->address }}
                    </a>
                @endforeach
            </ul>
        </div>
    @endif
@endif
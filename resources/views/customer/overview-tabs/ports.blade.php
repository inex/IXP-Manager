<div class="d-flex row">
    @if( $isSuperUser && !$c->statusNormal() )
        <div class="alert alert-danger" role="alert">
            <b>Warning! Customer status is not normal.</b>
            Many backend processes that configure interface related systems (for example
            MRTG, P2P statistics, Nagios, Smokeping, route collector, route servers, etc.)
            will skip members that do not have their customer status set to normal.
        </div>
    @endif

    @php
        $nbVi = 1;
    @endphp
    @foreach( $c->virtualInterfaces as $vi )
        @include( 'customer/overview-tabs/ports/port', [ 'c' => $c ,'vi' => $vi, 'nbVi' => $nbVi, 'isSuperUser' => $isSuperUser ] )
        @php
            $nbVi++;
        @endphp
    @endforeach
</div>
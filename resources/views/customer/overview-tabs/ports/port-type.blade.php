@foreach( $c->virtualInterfaces as $vi )
    @if( $vi->type() === $type )
        @include( 'customer/overview-tabs/ports/port', [ 'c' => $c ,'vi' => $vi, 'nbVi' => $nbVi, 'isSuperUser' => $isSuperUser ] )
        @php
            $nbVi++;
        @endphp
    @endif
@endforeach
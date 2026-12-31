@if( $forJson )
IXPM-OBJECT:   as-set
IXPM-KEY:      AS-SET-INEX-RS
@endif
as-set:         AS-SET-INEX-RS
descr:          ASNs connected to the Route Server system at INEX
descr:          INEX is an IXP located in Dublin, Ireland
admin-c:        INO7-RIPE
tech-c:         INO7-RIPE
notify:         ripe-notify@inex.ie
remarks:        INEX member ASNs are listed in AS-SET-INEX-CONNECTED
mnt-by:         INEX-NOC
@foreach( $customers as $c )
@if( $c->routeServerClient( ) )
members:        {!! $c->asMacro( 4, 'AS' ) !!}
@endif
@endforeach
source:         RIPE

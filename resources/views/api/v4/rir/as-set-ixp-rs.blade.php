@if( $forJson )
IXPM-OBJECT:    as-set
IXPM-KEY:       {!! 'AS-SET-IXP-RS' !!}@else
password:       {!! config('ixp_api.rir.password') !!}@endif

as-set:         AS-SET-IXP-RS
descr:          ASNs connected to the Route Server system at IXP
admin-c:        XYZ-RIPE
tech-c:         XYZ-RIPE
notify:         ripe-notify@example.com
remarks:        IXP member ASNs are listed in AS-SET-IXP-CONNECTED
mnt-by:         IXP-NOC
@foreach( $customers as $c )
@if( $c->routeServerClient( ) )
members:        {!! $c->asMacro( 4, 'AS' ) !!}
@endif
@endforeach
source:         RIPE
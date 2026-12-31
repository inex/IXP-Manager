@if( $forJson )
IXPM-OBJECT:    as-set
IXPM-KEY:       {!! 'AS-SET-IXP-CONNECTED' !!}@else
password:       {!! config('ixp_api.rir.password') !!}@endif

as-set:         AS-SET-IXP-CONNECTED
descr:          ASNs connected to the IXP
admin-c:        XYZ-RIPE
tech-c:         XYZ-RIPE
notify:         ripe-notify@example.com
remarks:        IXP member ASNs connected to the route servers are listed in AS-SET-IXP-CONNECTED
mnt-by:         IXP-NOC
@foreach( $asns as $asn => $details )
members:        {!! $details[ "asmacro" ] !!}
@endforeach
source:         RIPE

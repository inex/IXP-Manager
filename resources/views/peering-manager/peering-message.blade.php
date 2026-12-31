Dear {{ $peer->name }} Peering Team,

We are {{ $user->customer->name }} ({{ $user->customer->corpwww }}) and we are fellow members of {{ config( "identity.orgname" ) }} ({{ config( "identity.location.city" ) }}, {{ config( "identity.location.country") }}).

We would like to arrange peering session(s) with you on the following interface(s):

@foreach( $pp as $p )

@php
    $pmy = $p[ "my" ] /** @var $pmy \IXP\Models\VlanInterface */ ;
@endphp
@php
    $pyour = $p[ "your" ] /** @var $pyour \IXP\Models\VlanInterface */ ;
@endphp

### {{ $pmy->vlan->name }}

```
Our AS Number:     {{ $user->customer->autsys }}
@if( $pmy->ipvxEnabled( 4 ) && $pyour->ipvxEnabled( 4 ) )
Our IPv4 Address:  {{ $pmy->ipv4address->address }}
@if( $user->customer->peeringmacro )
Our IPv4 AS Macro: {{ $user->customer->peeringmacro }}
@endif
@endif

@if( $pmy->ipvxEnabled( 6 ) && $pyour->ipvxEnabled( 6 ) )
Our IPv6 Address:  {{ $pmy->ipv6address->address }}
Our IPv6 AS Macro: {{ $user->customer->asMacro( 6 ) }}@endif


@if( $user->customer->in_peeringdb )
We're on PeeringDB: https://www.peeringdb.com/asn/{{ $user->customer->autsys }}@endif

```


```
@if( $pmy->ipvxEnabled( 4 ) && $pyour->ipvxEnabled( 4 ) )
Your IPv4 Address: {{ $pyour->ipv4address->address }}
@endif
@if( $pmy->ipvxEnabled( 6 ) && $pyour->ipvxEnabled( 6 ) )
Your IPv6 Address: {{ $pyour->ipv6address->address }}
@endif
Your AS Number:    {{ $peer->autsys }}
```

@endforeach



### NOC Details for {{ $user->customer->name }}

The following are our NOC details for your reference:

* NOC Hours: {{ $user->customer->nochours }}
* NOC Phone: {{ $user->customer->nocphone }}
@if( $user->customer->noc24hphone )
* NOC 24h Phone: {{ $user->customer->noc24hphone }}
@endif
@if( $user->customer->nocfax )
* NOC Fax:       {{ $user->customer->nocfax }}
@endif
* NOC Email:     {{ $user->customer->nocemail }}
@if( $user->customer->nocwww )
* NOC WWW:       {{ $user->customer->nocwww }}
@endif


Kind regards,

The {{ $user->customer->name }} Peering Team


--

**NB:** the *From:* address of this email is a {{ config( "identity.orgname" ) }} blackhole address to avoid SPAM tagging. The *Reply-To:* header is correctly set to [{{ $user->customer->peeringemail }}](mailto:{!! ViewHelper::attr( $user->customer->peeringemail ) !!}). If your ticketing / email system does not pick this up automatically, please be sure to set it.


This email was composed with the assistance of the {{ config( "identity.orgname" ) }} Peering Manager which is part of your members area at: {{ config( "app.url" ) }}.

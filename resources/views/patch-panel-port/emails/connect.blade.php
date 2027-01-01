
Hi,

**ACTION REQUIRED - PLEASE SEE BELOW**

We have allocated the following cross connect demarcation point
for your connection to {{ config( 'identity.orgname' ) }}.

Please order a {{ $ppp->patchPanel->cableType() }} cross connect where our demarcation point is:

```
Facility:       {{ $ppp->patchPanel->cabinet->location->name }}
Rack:           {{ $ppp->patchPanel->cabinet->colocation }}
Colo Reference: {{ $ppp->colo_circuit_ref }}
Type:           {{ $ppp->patchPanel->cableType() }}
Patch panel:    {{ $ppp->patchPanel->name }}
Port:           {{ $ppp->name() }}
```

@if( $ppp->switchPort )
This request is in relation to the following connection:

```
Switch Port:   {{ $ppp->switchPort->switcher->name }}::{{ $ppp->switchPort->name }}
```
@endif

If you have any queries about this, please reply to this email.

@include('patch-panel-port/emails/signature')


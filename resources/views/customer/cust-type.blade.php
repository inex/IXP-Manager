@php
    /** @var \IXP\Models\Customer $c */
    $c = $cust;
@endphp

@if( $c->typeAssociate() )
    <span class="badge text-bg-warning tw:p-1">ASSOCIATE MEMBER</span>
@elseif( $c->typeProBono() )
    <span class="badge text-bg-info">PROBONO MEMBER</span>
@elseif( $c->typeInternal() )
    <span class="badge  text-bg-primary">INTERNAL INFRASTRUCTURE</span>
@elseif( $c->typeFull() )
    <span class="badge  text-bg-success">FULL MEMBER</span>
@else
    <span class="badge">UNKNOWN MEMBER TYPE</span>
@endif

@if( $c->hasLeft() )
    <span class="badge  text-bg-danger">ACCOUNT CLOSED</span>
@endif
@if( ViewHelper::resellerMode() )
    @if( $c->isReseller )
        <span class="badge  text-bg-secondary">RESELLER</span>
    @elseif( $c->reseller )
        <span class="badge  text-bg-secondary">RESOLD CUSTOMER</span>
    @endif
@endif

@if( !$c->typeAssociate()  &&  !$c->statusNormal() )
    @if( $c->statusNotConnected() )
        <span class="badge  text-bg-warning">NOT CONNECTED</span>
    @elseif( $c->statusSuspended() )
        <span class="badge  text-bg-danger">SUSPENDED</span>
    @else
        <span class="badge  text-bg-primary">UNKNOWN CUSTOMER STATUS</span>
    @endif
@endif
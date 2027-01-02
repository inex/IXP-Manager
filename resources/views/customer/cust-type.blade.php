@php
    /** @var \IXP\Models\Customer $c */
    $c = $cust;
@endphp

@if( $c->typeAssociate() )
    <span class="badge badge-warning tw:p-1">ASSOCIATE MEMBER</span>
@elseif( $c->typeProBono() )
    <span class="badge badge-info">PROBONO MEMBER</span>
@elseif( $c->typeInternal() )
    <span class="badge  badge-primary">INTERNAL INFRASTRUCTURE</span>
@elseif( $c->typeFull() )
    <span class="badge  badge-success">FULL MEMBER</span>
@else
    <span class="badge">UNKNOWN MEMBER TYPE</span>
@endif

@if( $c->hasLeft() )
    <span class="badge  badge-danger">ACCOUNT CLOSED</span>
@endif
@if( ViewHelper::resellerMode() )
    @if( $c->isReseller )
        <span class="badge  badge-secondary">RESELLER</span>
    @elseif( $c->reseller )
        <span class="badge  badge-secondary">RESOLD CUSTOMER</span>
    @endif
@endif

@if( !$c->typeAssociate()  &&  !$c->statusNormal() )
    @if( $c->statusNotConnected() )
        <span class="badge  badge-warning">NOT CONNECTED</span>
    @elseif( $c->statusSuspended() )
        <span class="badge  badge-danger">SUSPENDED</span>
    @else
        <span class="badge  badge-primary">UNKNOWN CUSTOMER STATUS</span>
    @endif
@endif
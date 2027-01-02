@if( $cust->typeAssociate() )
    <span class="badge text-bg-warning">ASSOCIATE MEMBER</span>
@elseif( $cust->typeProBono() )
    <span class="badge text-bg-info">PROBONO MEMBER</span>
@elseif( $cust->typeInternal() )
    <span class="badge text-bg-primary">INTERNAL INFRASTRUCTURE</span>
@elseif( $cust->typeFull() )
    <span class="badge text-bg-success">FULL MEMBER</span>
@else
    <span class="badge text-bg-dark">UNKNOWN MEMBER TYPE</span>
@endif
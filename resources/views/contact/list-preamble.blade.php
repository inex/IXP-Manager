@if( $data[ 'params'][ "contactGroups" ] && isset( $data[ 'params'][ "contactGroups" ][ $data[ 'params'][ "cg" ] ] ) )
    <h3> Filtered for Group : {{ $data[ 'params'][ "contactGroups" ][ $data[ 'params'][ "cg" ] ] }} </h3>
@endif


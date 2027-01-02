@if( $data[ 'params'][ 'portStates'][ $state ] === 'up' )
    <span class="badge badge-success">
        Up
    </span>
@elseif( $data[ 'params'][ 'portStates'][ $state ] === 'down' )
    <span class="badge badge-danger">
        Down
    </span>
@else
    <span class="badge badge-warning">
        {{ $data[ 'params'][ 'portStates'][ $state ] }}
    </span>
@endif
@if( $data[ 'params'][ 'portStates'][ $state ] === 'up' )
    <span class="badge text-bg-success">
        Up
    </span>
@elseif( $data[ 'params'][ 'portStates'][ $state ] === 'down' )
    <span class="badge text-bg-danger">
        Down
    </span>
@else
    <span class="badge text-bg-warning">
        {{ $data[ 'params'][ 'portStates'][ $state ] }}
    </span>
@endif
<form method="POST" action="{{ route( 'switch-user@switchBack' ) }}">
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
    <button type="submit"
            @if( $id )id="{{ $id }}" @endif
            @if( $class )class="{{ $class }}" @endif
    >
        Switch Back
    </button>
</form>
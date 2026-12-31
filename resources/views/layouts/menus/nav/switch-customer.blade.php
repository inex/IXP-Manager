@if( Auth::getUser()->custid === $cust->id )
    <span id="switch-cust-{{ $cust->id }}" class="dropdown-item active cursor-default">
        {{ $cust->name }}
    </span>
@else
    <form method="POST" action="{{ route( 'switch-customer@switch', [ 'cust' => $cust->id ] ) }}">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <button type="submit" id="switch-cust-{{ $cust->id }}" class="dropdown-item">
            {{ $cust->name }}
        </button>
    </form>
@endif

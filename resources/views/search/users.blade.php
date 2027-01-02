<div class="col-sm-12">
    <h3>
        Users
    </h3>
    <table class="table table-striped w-100" data-ixp-list="plain">
        <thead class="table-light">
            <tr>
                <th>
                    Username (history)
                </th>
                <th>
                    E-Mail
                </th>
                <th>
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                </th>
                <th>
                    Created
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach( $results[ 'users' ] as $user )
                                <tr>
                    <td>
                        <a href="{{ route( "login-history@view", [ "id" => $user->id ] ) }}">
                            {{ $user->username }}
                        </a>
                    </td>
                    <td>
                        {{ $user->email }}
                    </td>
                    <td>
                        @if( ( $nb = $user->customers->count() ) > 1 )
                            <a href="{{ route( 'user@edit' , [ 'u' => $user->id ] ) }}" class="badge text-bg-info">
                                Multiple ({{ $nb }})
                            </a>
                        @else
                            <a href="{{ route( "customer@overview" , [ 'cust' => $user->custid ] ) }}">
                                {{ $user->customers->first()->name }}
                            </a>
                        @endif
                    </td>
                    <td>
                        {{ $user->created_at }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
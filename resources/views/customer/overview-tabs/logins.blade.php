<table class="table table-striped table-responsive-ixp-action collapse w-100">
    <thead class="table-light">
    <tr>
        <th>
            Username
        </th>
        <th>
            Email
        </th>
        <th>
            Last Login
        </th>
        <th>
            Last Login From
        </th>
        <th>
            Actions
        </th>
    </tr>
    </thead>
    <tbody>
        @foreach( $c->customerToUser as $c2u )
            @php
                $user = $c2u->user;
            @endphp
            <tr>
                <td>
                    {{ $user->username }}
                </td>
                <td>
                    {{ $user->email }}
                </td>
                <td>
                    {!! $c2u->last_login_date ?? '<em>Never</em>' !!}
                </td>
                <td>
                    {{ $c2u->last_login_from }}
                </td>
                <td>
                    @if( $c2u->userLoginHistories->count() )
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-white have-tooltip" title="History" href="{{ route( "login-history@view", [ 'id' => $c2u->user_id ] ) }}">
                                <i class="fa fa-history"></i>
                            </a>
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
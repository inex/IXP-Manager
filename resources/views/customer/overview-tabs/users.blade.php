<table class="table border shadow-sm table-striped collapse w-100" data-ixp-list="plain">
    <thead class="table-light">
        <tr>
            <th>
                Name
            </th>
            <th>
                Username
            </th>
            <th>
                Type
            </th>
            <th>
                Email
            </th>
            <th>
                Last Login
            </th>
            <th>
                Flags
            </th>
            <th>
                Actions
                <a id="users-add-btn" class="btn btn-white btn-sm ms-2" href="{{ route( "user@create-wizard", [ 'cust' => $c->id ] ) }}">
                    <i class="fa fa-plus"></i>
                </a>
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach( $c->customerToUser as $c2u )
            @php
                $user       = $c2u->user;
                $u2fa       = $user->user2FA;
                $nbCusts    =  $user->customers->count();
            @endphp
            <tr>
                <td>
                    {{ $user->name }}
                </td>
                <td>
                    {{ $user->username }}
                </td>
                <td>
                    {{ \IXP\Models\User::$PRIVILEGES[ $c2u->privs ] }}
                </td>
                <td>
                    {{ $user->email }}
                </td>
                <td>
                    {!! $c2u->last_login_date ?? '<em>Never</em>' !!}
                </td>
                <td>
                    @if( $u2fa && $u2fa->isEnabled() )
                        <span class="badge text-bg-success">2FA</span>
                    @else
                        <span class="badge text-bg-danger">2FA</span>
                    @endif

                    @if( config( 'auth.peeringdb.enabled' ) && $user->peeringdb_id )
                        <span class="badge text-bg-info">OAuth</span>
                    @endif
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <a class="btn btn-white" href="{{ route( "user@edit", [ "u" => $c2u->user_id ] ) }}">
                            <i class="fa fa-pencil"></i>
                        </a>

                        <a class="btn btn-white" id="btn-delete-{{ $c2u->user_id }}"
                           href="{{ $nbCusts > 1 ? route( 'customer-to-user@delete', [ 'c2u' => $c2u->id ] ) : route(  'user@delete', [ 'u' => $c2u->user_id ] ) }}"
                           title="Delete" data-ixp-confirm="Do you really want to delete this user?" data-ixp-title="Delete User">
                            <i class="fa fa-trash"></i>
                        </a>

                        <button form="form-switch-user-{{ $c2u->id }}" type="submit" class="btn btn-white" {{ $user->disabled || Auth::id() === $c2u->user_id ? "disabled" : "" }} title="Log in as this user...">
                            <i class="fa fa-user"></i>
                        </button>

                        <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <form id="welcome-email" method="POST" action="{{ route('user@welcome-email', [ 'u' => $c2u->user_id ] ) }}">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="resend" value="1">
                                <button class="dropdown-item" type="submit">
                                    Resend welcome email
                                </button>
                            </form>

                            <a class="dropdown-item" href="{{ route( "login-history@view", [ 'id' => $c2u->user_id ] ) }}">
                                Login history
                            </a>
                            @if( $isSuperUser )
                                @if( $u2fa && $u2fa->isEnabled() )
                                    <a id="d2f-option-remove-2fa-{{ $u2fa->id }}" class="dropdown-item" href="{{ route( '2fa@delete', [ 'user' => $c2u->user_id ] ) }}" data-ixp-method="post" data-ixp-confirm="Do you really want to delete the 2FA for this user?" data-ixp-title="Delete 2FA">
                                        Remove 2FA
                                    </a>
                                @endif
                            @endif
                        </ul>
                    </div>

                    <form id="form-switch-user-{{ $c2u->id }}" method="POST" action="{{ route( "switch-user@switch" , [ "c2u" => $c2u->id ] ) }}">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

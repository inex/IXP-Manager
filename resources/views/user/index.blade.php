@extends( 'layouts/ixpv4' )

@php
    $isSuperUser  =  Auth::user()->isSuperUser();
    $authId       = Auth::id();
@endphp

@section( 'page-header-preamble' )
    Users
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/usage/users/">
            Documentation
        </a>

        <a id="add-user" class="btn btn-white" href="{{ route('user@create-wizard') }}">
            <i class="fa fa-plus"></i>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            <table id='table-list' class=" table table-striped" width="100%" {!! Auth::user()->isSuperUser() ? 'data-ixp-list' : 'data-ixp-list="plain"' !!} data-order='[[ 1, "asc" ]]'>
                <thead class="table-light">
                    <tr>
                        <th>
                            Name
                        </th>
                        <th>
                            Username
                        </th>
                        <th>
                            Email
                        </th>
                        @if( $isSuperUser )
                            <th>
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                            </th>
                        @endif
                        <th>
                            Privs
                        </th>
                        <th>
                            Flags
                        </th>
                        <th>
                            Created
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $users as $u )
                        <tr>
                            <td>
                                {{ $u[ 'name' ] }}
                            </td>
                            <td>
                                {{ $u[ 'username' ] }}
                                @if( $u[ 'disabled' ] )
                                    <span class="badge text-bg-danger">X</span>
                                @endif
                            </td>
                            <td>
                                {{ $u[ 'email' ] }}
                            </td>

                            @if( $isSuperUser )
                                <td>
                                    @if( $u['nbC2U'] > 1 )
                                        <a href="{{ route( 'user@edit' , [ 'u' => $u[ 'id' ] ] ) }}" class="badge text-bg-info">
                                          Multiple ({{ $u['nbC2U'] }})
                                        </a>
                                    @else
                                        @if( !$u['customer'] || !$u[ 'custid' ] )
                                            <span class="badge text-bg-warning">DB Issue?</span> User not affiliated to a customer.
                                        @else
                                            <a href="{{ route( "customer@overview" , [ 'cust' => $u[ 'custid' ] ] ) }}">
                                                {{ $u['customer'] }}
                                            </a>
                                        @endif
                                    @endif
                                </td>
                            @endif
                            <td>
                                {{ \IXP\Models\User::$PRIVILEGES_TEXT_VSHORT[ $u[ "privileges" ] ] ?? 'X' }}
                                {{ $u[ 'nbC2U' ] > 1 ? "*": "" }}
                            </td>
                            <td data-sort="{{ $u[ 'u2fa_enabled' ] ? 1 : 0 }}">
                                @if( $u[ 'u2fa_enabled' ] )
                                    <span class="badge text-bg-success">2FA</span>
                                @else
                                    <span class="badge text-bg-danger">2FA</span>
                                @endif

                                @if( $u[ 'password_throttled' ] || ( config('google2fa.enabled') && $u[ 'u2fa_fail_count' ] >= config( 'auth.lockout.two_factor_attempts' ) ) )
                                    <span id="lockout-state-{{ $u['id'] }}" class="badge text-bg-danger"><i class="fa fa-lock"></i>
                                        @php
                                            $locks = [];
                                            if ( $u[ 'password_throttled' ] ) {
                                                $locks[] = 'PW';
                                            }
                                            if ( $u[ 'u2fa_fail_count' ] >= config( 'auth.lockout.two_factor_attempts' ) ) {
                                                $locks[] = '2FA';
                                            }
                                        @endphp
                                        {{ implode( ' + ', $locks ) }}
                                    </span>
                                @endif

                                @if( config( 'auth.peeringdb.enabled' ) && $u['peeringdb_id'] )
                                    <span class="badge text-bg-info">OAuth</span>
                                @endif
                            </td>
                            <td>
                                {{ $u[ "created" ] }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a class="btn btn-white" href="{{ route('user@view' , [ 'u' => $u[ 'id' ] ] ) }}"  title="Preview">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a class="btn btn-white" id='btn-edit-{{ $u[ 'id' ] }}' href="{{ route('user@edit' , [ 'u' => $u[ 'id' ] ] ) }} " title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    @if( $isSuperUser )
                                        <a class="btn btn-white" id="btn-delete-{{ $u[ 'id' ] }}" href="{{ route( 'user@delete', [ 'u' => $u[ 'id' ] ] ) }}" title="Delete"
                                            data-ixp-confirm="Are you sure you want to delete this user and its {{ $u[ 'nbC2U' ] }} {{ config( 'ixp_fe.lang.customer.one' ) }} links?" data-ixp-title="Delete User"
                                            data-ixp-other="{{ json_encode( [ 'label' => 'See ' . config( 'ixp_fe.lang.customer.one' ) . ' links', 'href' => route( 'user@edit', [ 'u' => $u[ 'id' ] ] ) ] ) }}">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    @else
                                        <a class="btn btn-white" id="btn-delete-{{ $u[ 'id' ] }}" href="{{ $nbC2u[ $u[ 'id' ] ][ 'nbC2U' ] > 1 ? route( 'customer-to-user@delete' , [ 'c2u' => $u[ 'c2uid' ] ] ) : route('user@delete' , [ 'u' => $u[ 'id' ] ] ) }}" title="Delete" data-ixp-confirm="Do you really want to unlink this {{ config( 'ixp_fe.lang.customer.one' ) }} from this user?" data-ixp-title="Delete {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} To User">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    @endif

                                    @if( $isSuperUser )
                                        <button id="d2f-more-options-{{ $u[ 'id' ] }}" type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <form id="welcome-email" method="POST" action="{{ route('user@welcome-email', [ 'u' => $u[ 'id' ] ] ) }}">
                                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                                <button class="dropdown-item" type="submit">
                                                    Resend welcome email
                                                </button>
                                            </form>

                                            <a class="dropdown-item" href="{{ route( "login-history@view", [ 'id' => $u['id'] ] ) }}">
                                                Login history
                                            </a>
                                            @if( $u['c2uid'] )
                                                <form method="POST" action="{{ route( "switch-user@switch", [ "c2u" => $u['c2uid'] ] ) }}">
                                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                                    <button type="submit" id="d2f-option-login-as-{{ $u[ 'id' ] }}" class="dropdown-item" {{ $u[ 'disabled' ] || $authId  === $u['id'] || session()->exists('switched_user_from') ? "disabled" : "" }}>
                                                        Login as
                                                    </button>
                                                </form>
                                            @endif

                                            @if( $u['u2fa_enabled'] )
                                                <a id="d2f-option-remove-2fa-{{ $u[ 'id' ] }}" class="dropdown-item" href="{{ route( '2fa@delete', [ 'user' => $u[ 'id' ] ] ) }}" data-ixp-method="post" data-ixp-confirm="Do you really want to delete the 2FA for this user?" data-ixp-title="Delete 2FA">
                                                    Remove 2FA
                                                </a>
                                            @endif

                                            @if( $u['password_fail_count'] > 0 )
                                                <a id="d2f-option-reset-password-lockout-state-{{ $u[ 'id' ] }}" class="dropdown-item reset-password-lockout-state" href="{{ route('user@reset-password-lockout-state', [ 'user' => $u[ 'id' ] ] ) }}" data-ixp-method="post" data-ixp-button="Reset" data-ixp-confirm="Do you really want to reset the password failure count for this user?" data-ixp-title="Reset Password Lockout">
                                                    Reset password lockout state
                                                </a>
                                            @endif

                                            @if( config('google2fa.enabled') && $u['u2fa_fail_count'] > 0 )
                                                <a id="d2f-option-reset-2fa-lockout-state-{{ $u[ 'id' ] }}" class="dropdown-item reset-2fa-lockout-state" href="{{ route('2fa@reset-lockout-state', [ 'user' => $u[ 'id' ] ] ) }}" data-ixp-method="post" data-ixp-button="Reset" data-ixp-confirm="Do you really want to reset the 2FA failure count for this user?" data-ixp-title="Reset 2FA Lockout State">
                                                    Reset 2FA lockout state
                                                </a>
                                            @endif
                                        </ul>

                                    @elseif( Auth::user()->isCustAdmin() && (config('google2fa.enabled') && $u[ 'u2fa_fail_count' ] >= config( 'auth.lockout.two_factor_attempts' ) ) )
                                    {{-- This dropdown contains a single button that's only there when specific conditions are met. Check them before creating the dropdown. --}}
                                        <button id="d2f-more-options-{{ $u[ 'id' ] }}" type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if( $u['u2fa_fail_count'] > 0 )
                                                <a id="d2f-option-reset-2fa-lockout-state-{{ $u[ 'id' ] }}" class="dropdown-item reset-2fa-lockout-state" href="{{ route( '2fa@reset-lockout-state', [ 'user' => $u[ 'id' ] ] ) }}" data-ixp-method="post" data-ixp-button="Reset" data-ixp-confirm="Do you really want to reset the 2FA failure count for this user?" data-ixp-title="Reset 2FA Lockout State">
                                                    Reset 2FA lockout state
                                                </a>
                                            @endif
                                        </ul>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-5">
        <p class="card-body mb-0">
            <b>Privileges:</b> CU - Cust User; CA - Cust Admin; SU - Super User.<br>
            <b>Flags:</b> <span class="badge text-bg-success">2FA</span> - Two-factor authentication is enabled; <span class="badge text-bg-success">OAuth</span> - user created via PeeringDB OAuth; <span class="badge text-bg-danger"><i class="fa fa-lock"></i>PW</span> - user's login is throttled due to recent failed password attempts; <span class="badge text-bg-danger"><i class="fa fa-lock"></i>2FA</span> - user's 2FA is locked because of {{ config('auth.lockout.two_factor_attempts') }} failed attempts. <br>
            <b>Disabled Users:</b> - identified with <span class="badge text-bg-danger">X</span> badge beside username.
        </p>
    </div>
@endsection
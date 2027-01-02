@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Security / Two Factor Authentication
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card">
                <div class="card-header">
                    <h3>
                        Two Factor Authentication
                    </h3>
                </div>
                <div class="card-body">
                    <p>
                        Two factor authentication (2FA) strengthens access security by requiring two authentication methods
                        to verify your identity. Two-factor authentication protects against phishing, social
                        engineering and password brute force attacks and secures your logins from attackers exploiting weak
                        or stolen credentials.
                    </p>
                    <p class="tw:pb-8 tw:border-b-2">
                        <b>IXP Manager</b> supports a Time-based One-time Password (TOTP) algorithm specified in
                        <a href="https://tools.ietf.org/html/rfc6238">RFC 6238</a> and is compatible with all major
                        two factor authentication apps.
                    </p>

                    @if( !$user->user2FA || !$user->user2FA->enabled )
                        @include( 'user/2fa/configure/enable' )
                    @else
                        @include( 'user/2fa/configure/manage' )
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
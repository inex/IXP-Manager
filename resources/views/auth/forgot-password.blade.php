@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Reset Password
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}
            <div class="text-center my-4">
                @if( config( "identity.biglogo" ) )
                    <img alt="IXP Manager Logo" class="ixp-narrow" src="{!! ViewHelper::attr( config( "identity.biglogo" ) ) !!}" />
                @else
                    <h2>
                        [Your Logo Here]
                    </h2>
                    <div>
                        Configure <code>IDENTITY_BIGLOGO</code> in <code>.env</code>.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="ixp-narrow">
                {!! Former::open()->method( 'POST' )
                    ->action( route( 'forgot-password@reset-email' ) )
                    ->class( "card card-body p-4 mb-4" ) !!}

                <p class="mb-4 text-secondary fw-bold">
                    Please enter your username and we will send you a password reset token by email.
                </p>

                <div class="mb-5">
                    <label class="col-form-label" for="username">
                        Username
                    </label>
                    <input name="username" class="form-control" id="username" type="text" placeholder="Username" autofocus value="{{ old('username') }}">
                    @foreach( $errors->get( 'username' ) as $err )
                        <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                    @endforeach
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <a href="{{ route( "forgot-password@showUsernameForm" ) }}">
                        Forgot Username?
                    </a>

                    <a class="btn btn-white" href="{{ route('login@login' ) }}">
                        Cancel
                    </a>

                    <button class="btn btn-primary" type="submit">
                        Submit
                    </button>
                </div>
            </div>
            {!! Former::close() !!}
        </div>
    </div>
@endsection

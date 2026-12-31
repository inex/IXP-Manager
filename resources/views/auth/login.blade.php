@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Login to {{ config( "identity.sitename" ) }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-12">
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
                    ->action( route( 'login@login' ) )
                    ->class( "card card-body p-4 mb-4" ) !!}
                <div class="mb-4">
                    <label class="col-form-label" for="username">
                        Username
                    </label>
                    <input name="username" class="form-control" id="username" type="text" placeholder="Username" autofocus value="{{ old('username') }}">
                    @foreach( $errors->get( 'username' ) as $err )
                        <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                    @endforeach
                </div>

                <div class="mb-4">
                    <label class="col-form-label" for="password">
                        Password
                    </label>
                    <input name="password" class="form-control" id="password" type="password" placeholder="...">
                    @foreach( $errors->get( 'password' ) as $err )
                        <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                    @endforeach
                </div>

                <div class="mb-4">
                    <label class="d-block text-secondary fw-bold">
                        <input class="me-2" type="checkbox" name="remember" id="remember-me" value="1">
                        <span class="small">
                            Remember me
                        </span>
                    </label>
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <a href="{{ route( "forgot-password@show-form" ) }}">
                        Forgot Password?
                    </a>

                    <button id="login-btn" class="btn btn-primary" type="submit">
                        Sign In
                    </button>
                </div>

                @if( config( 'auth.peeringdb.enabled' ) )
                    <hr class="my-3">
                    <p class="text-center fs-5 fst-italic text-secondary">or login with</p>
                    <p class="text-center">
                        <a href="{{ route('auth:login-peeringdb') }}">
                            <img class="d-inline" width="60%" src="{{ asset( 'images/pdb-logo-coloured.png' ) }}">
                        </a>
                    </p>
                @endif

                {!! Former::close() !!}

            </div>
        </div>
    </div>
@endsection

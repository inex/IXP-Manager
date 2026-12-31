@extends( 'layouts/ixpv4' )

@use( 'Illuminate\Support\Js' )

@section( 'page-header-preamble' )
    Password Reset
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
                     ->action( route( 'reset-password@reset' ) )
                     ->class( "card card-body p-4 mb-4" ) !!}

                 <p class="mb-4 text-secondary fw-bold">
                     Please enter your username, the token that was emailed to you and a new password below.
                 </p>

                 <div class="mb-4">
                     <label class="col-form-label" for="username">
                         Username
                     </label>

                     <input name="username" class="form-control" id="username" type="text" placeholder="Username" value="{{ $username }}">
                     @foreach( $errors->get( 'username' ) as $err )
                         <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="mb-4">
                     <label class="col-form-label" for="token">
                         Token
                     </label>
                     <input name="token" class="form-control" id="token" type="text" placeholder="" value="{{ $token }}">
                     @foreach( $errors->get( 'token' ) as $err )
                         <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="mb-4">
                     <label class="col-form-label" for="password">
                         Password
                     </label>
                     <input name="password" class="form-control" id="password" type="password" autofocus placeholder="******************">
                     @foreach( $errors->get( 'password' ) as $err )
                         <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="mb-4">
                     <label class="col-form-label" for="password_confirmation">
                         Confirm Password
                     </label>
                     <input name="password_confirmation" class="form-control" id="password_confirmation" type="password" placeholder="******************">
                     @foreach( $errors->get( 'password_confirmation' ) as $err )
                         <p class="text-danger small fst-italic mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="d-flex align-items-center justify-content-between">
                     <a href="{{ route( "login@login" ) }}">
                         Return to Login
                     </a>
                     <button class="btn btn-primary" type="submit">
                         Reset
                     </button>
                 </div>

                 <hr>

                 <div>
                     <a class="btn-password-policy" href="#" data-policy="{!! ViewHelper::attr( Js::encode( $policy ) ) !!}">Show password policy</a>
                 </div>
            </div>
            {!! Former::close() !!}
        </div>
    </div>
@endsection

@section( 'scripts' )
@include( 'auth/js/show-password-policy' )
@endsection

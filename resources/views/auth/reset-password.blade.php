@extends( 'layouts/ixpv4' )

@use( 'Illuminate\Support\Js' )

@section( 'page-header-preamble' )
    Password Reset
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}
            <div class="tw:text-center tw:my-6">
                @if( config( "identity.biglogo" ) )
                    <img alt="IXP Manager Logo" class="tw:inline img-fluid tw:w-full tw:max-w-sm tw:mx-auto" src="{!! ViewHelper::attr( config( "identity.biglogo" ) ) !!}" />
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
             <div class="tw:w-full tw:max-w-sm tw:mx-auto">
                 {!! Former::open()->method( 'POST' )
                     ->action( route( 'reset-password@reset' ) )
                     ->class( "tw:bg-white tw:shadow-md tw:rounded-sm tw:px-8 tw:pt-6 tw:pb-8 tw:mb-6" ) !!}

                 <p class="tw:mb-6 tw:text-grey-dark tw:font-bold">
                     Please enter your username, the token that was emailed to you and a new password below.
                 </p>

                 <div class="tw:mb-6">
                     <label class="col-form-label" for="username">
                         Username
                     </label>

                     <input name="username" class="form-control" id="username" type="text" placeholder="Username" value="{{ $username }}">
                     @foreach( $errors->get( 'username' ) as $err )
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="tw:mb-6">
                     <label class="col-form-label" for="token">
                         Token
                     </label>
                     <input name="token" class="form-control" id="token" type="text" placeholder="" value="{{ $token }}">
                     @foreach( $errors->get( 'token' ) as $err )
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="tw:mb-6">
                     <label class="col-form-label" for="password">
                         Password
                     </label>
                     <input name="password" class="form-control" id="password" type="password" autofocus placeholder="******************">
                     @foreach( $errors->get( 'password' ) as $err )
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="tw:mb-6">
                     <label class="col-form-label" for="password_confirmation">
                         Confirm Password
                     </label>
                     <input name="password_confirmation" class="form-control" id="password_confirmation" type="password" placeholder="******************">
                     @foreach( $errors->get( 'password_confirmation' ) as $err )
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2">{{ $err }}</p>
                     @endforeach
                 </div>

                 <div class="tw:flex tw:items-center tw:justify-between">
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

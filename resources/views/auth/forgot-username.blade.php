@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Forgot Username
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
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
                    ->action( route( 'forgot-password@username-email' ) )
                    ->class( "tw:bg-white tw:shadow-md tw:rounded-sm tw:px-8 tw:pt-6 tw:pb-8 tw:mb-6" ) !!}

                <p class="tw:mb-6 tw:text-grey-dark tw:font-bold">
                    Please enter your email address and we will send you any related username(s) by email.
                </p>

                <div class="tw:mb-16">
                    <label class="col-form-label" for="email">
                        Email
                    </label>
                    <input name="email" class="form-control" id="email" type="text" placeholder="name@example.com" autofocus value="{{ old('email') }}">
                    @foreach( $errors->get( 'email' ) as $err )
                        <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2">{{ $err }}</p>
                    @endforeach
                </div>

                <div class="tw:flex tw:items-center tw:justify-between">
                    <a href="{{ route( "forgot-password@show-form" ) }}">
                        Forgot Password?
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

{{-- The logo above the forms to log in and so on. In dark mode it has a white background, unless there is another one for that. --}}
<div class="text-center my-4">
    @if( config( 'identity.biglogo' ) )
        @php( $darkLogo = config( 'identity.biglogo_dark' ) )
        <img alt="IXP Manager Logo" class="ixp-narrow {{ $darkLogo ? 'ixp-light-only' : 'ixp-on-light' }}" src="{{ config( 'identity.biglogo' ) }}" />
        @if( $darkLogo )
            <img alt="IXP Manager Logo" class="ixp-narrow ixp-dark-only" src="{{ $darkLogo }}" />
        @endif
    @else
        <h2>
            [Your Logo Here]
        </h2>
        <div>
            Configure <code>IDENTITY_BIGLOGO</code> in <code>.env</code>.
        </div>
    @endif
</div>

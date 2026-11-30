@component('mail::message')

{{ __( ':site - Logins Throttled', [ 'site' => config( 'identity.sitename' ) ] ) }}


{{ __( 'To whom it may concern,' ) }}

{{ __( 'Logins to your user account on :site have been throttled due to too many logins with the wrong password.', [ 'site' => '**' . config( 'identity.sitename' ) . '**' ] ) }}

{{ __( 'You will have to wait between login attempts until the throttle clears.' ) }}

{{ __( 'If this is unexpected, or you require assistance, please contact support on the email below.' ) }}

{{ __( 'Thanks and kind regards,' ) }}


{{ config( 'identity.name' ) }}

[{{ config( 'identity.email' ) }}](mailto:{{ config( 'identity.email' ) }})

@endcomponent
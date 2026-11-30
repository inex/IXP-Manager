@component('mail::message')
@php
    // the support address as a markdown link, kept out of the translatable text
    $email = '[' . config( 'identity.email' ) . '](mailto:' . config( 'identity.email' ) . ')';
@endphp

{{ __( ':site - Account Restricted', [ 'site' => config( 'identity.sitename' ) ] ) }}


{{ __( 'To whom it may concern,' ) }}

{{ __( 'Your user account on :site has been locked due to too many failed two factor login attempts.', [ 'site' => '**' . config( 'identity.sitename' ) . '**' ] ) }}

{{ __( "If this wasn't you, it means that someone else has your username and password and you should reset your password immediately and contact our operations team on :email and let us know.", [ 'email' => $email ] ) }}

@if($referToCustAdmin)
{{ __( 'To have the 2FA restriction removed, you will need to contact support :email, or an admin user at :name.', [ 'email' => $email, 'name' => $referToCustAdmin->name ] ) }}
@else
{{ __( 'To have the 2FA restriction removed, you will need to contact support :email.', [ 'email' => $email ] ) }}
@endif

{{ __( 'Thanks and kind regards,' ) }}


{{ config( 'identity.name' ) }}

[{{ config( 'identity.email' ) }}](mailto:{{ config( 'identity.email' ) }})

@endcomponent
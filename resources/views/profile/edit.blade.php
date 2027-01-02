@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    My Profile
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
        </div>
    </div>

    <div class="row">
        @include( 'profile/password-form' )
        @include( 'profile/details-form', [ 'details' => $details ] )
    </div>

    <div class="row mt-4">
        @include( 'profile/2fa-form' )

        @include( 'profile/notes-form', [ 'notesNotifications' => $notesNotifications ] )

        @include( 'profile/mailling-lists-form', [ 'mailingListSubscriptions' => $mailingListSubscriptions ] )
    </div>
@endsection

@section( 'scripts' )
@include( 'profile/js/show-password-policy' )
@endsection

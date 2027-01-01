@extends( 'layouts/ixpv4' )

@use( 'IXP\Models\Customer' )
@use( 'IXP\Models\User' )
@php
    $auth             = Auth::user();
    $isSuperUser      = $auth->isSuperUser();
    $customersToUser  = $user->customerToUser ?? [];
@endphp

@section( 'page-header-preamble' )
    Users  / {{ $isAdd ? 'Create' : 'Edit' }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/usage/users/">
            Documentation
        </a>

        <a id="add-user" class="btn btn-white" href="{{ route('user@list') }}">
            <i class="fa fa-list"></i>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card">
                <div class="card-body">
                    {!! Former::open()->method(  $isAdd ? 'POST' : 'PUT' )
                        ->id( 'form' )
                        ->action( $isAdd ?
                            route('user@store' ) :
                            route('user@update', [ 'u' => $user->id ] ) )
                        ->customInputWidthClass( 'col-lg-4 col-sm-6' )
                        ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
                        ->actionButtonsCustomClass( "grey-box") !!}

                    <div class="col-sm-12">
                        {!! Former::text( 'name' )
                            ->label( 'Name' )
                            ->placeholder( 'Firstname Lastname' )
                            ->blockHelp( "The full name of the user." )
                            ->disabled( $user ? ( !$isSuperUser && $auth->id !== $user->id ? true : false ) : $disableInputs ) !!}

                        {!! Former::text( 'username' )
                            ->label( 'Username' )
                            ->placeholder( 'joebloggs123' )
                            ->blockHelp( "The user's username. A single lowercase word matching the regular expression:<br><br><code>/^[a-z0-9\-_]{3,255}$/</code>" )
                            ->disabled( $disableInputs ) !!}

                        {!! Former::text( 'email' )
                            ->label( 'Email' )
                            ->placeholder( 'name@example.com' )
                            ->blockHelp( "The user's email address." )
                            ->disabled( $disableInputs ) !!}

                        {!! Former::checkbox( 'disabled' )
                            ->label('&nbsp;')
                            ->text( 'Enabled' )
                            ->value( 1 )
                            ->check()
                            ->inline()
                            ->blockHelp( 'Disabled users cannot log in to IXP Manager.' )
                            ->disabled( $disableInputs ) !!}

                        @if( $disableInputs )
                            {!! Former::hidden( 'disabled' ) !!}
                        @endif

                        @if( !config( 'ixp_fe.user.hide_mobile') )

                        {!! Former::text( 'authorisedMobile' )
                            ->label( 'Mobile' )
                            ->placeholder( ViewHelper::attr( config( 'ixp_fe.customer.form.placeholders.phone' ) ) )
                            ->blockHelp( "The user's mobile phone number." )
                            ->disabled( $user ? ( !$isSuperUser && $auth->id !== $user->id ? true : false ) : $disableInputs) !!}
                        @endif

                        @if( $isSuperUser && $user )
                            {!! Former::actions(
                                Former::primary_submit( $isAdd ? 'Create' : 'Save Changes' ),
                                Former::secondary_link( 'Cancel' )->href( "" )->id( "btnCancel" ),
                                Former::success_button( 'Help' )->id( 'help-btn' )
                            ) !!}

                            <div id="extra-message"></div>

                            <table class="table table-striped mt-4 collapse" data-ixp-list="plain">
                                <thead class="table-light">
                                    <tr>
                                        <th>
                                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                                        </th>
                                        <th>
                                            Privilege
                                        </th>
                                        <th>
                                            Created By
                                        </th>
                                        <th>
                                            Action

                                            <a id="add-c2u-btn" class="btn btn-white btn-sm ms-2" href="{{ route( "customer-to-user@create" , [ "email" => $user->email ] ) }}">
                                                <i class="fa fa-plus"></i>
                                            </a>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach( $customersToUser as $c2u )
                                        <tr>
                                            <td>
                                                {{ $c2u->customer->name }}
                                            </td>
                                            <td>
                                                {!! Former::select( 'privs_' . $c2u->id )
                                                    ->label( '' )
                                                    ->placeholder( 'Select a privilege' )
                                                    ->dataObjectId( $c2u->id )
                                                    ->fromQuery( $isSuperUser && $c2u->customer->typeInternal()  ?
                                                        User::$PRIVILEGES_TEXT : User::$PRIVILEGES_TEXT_NONSUPERUSER, 'name' )
                                                    ->addClass( 'chzn-select privs' )
                                                    ->blockHelp( 'The user\'s privileges / access level. See <a target="_blank" href="https://docs.ixpmanager.org/latest/usage/users/#types-of-users">'
                                                        . 'the official documentation here</a>.'
                                                    ) !!}
                                            </td>
                                            <td>
                                                {{ $c2u->extra_attributes['created_by']['type'] ?? '' }}
                                            </td>
                                            <td>
                                                <a class="btn btn-white" id="btn-delete-c2u-{{ $c2u->id }}"
                                                   href="{{ count( $customersToUser ) > 1 ? route( 'customer-to-user@delete', [ 'c2u' => $c2u->id ] ) : route('user@delete', [ 'u' => $c2u->user_id ] ) }}" title="Delete" data-ixp-confirm="Do you really want to unlink this {{ config( 'ixp_fe.lang.customer.one' ) }} from this user?" data-ixp-title="Delete {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} To User">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            @if( $isSuperUser )
                                {!! Former::select( 'custid')
                                    ->label( ViewHelper::attr( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) )
                                    ->placeholder( ViewHelper::attr( 'Select a ' . config( 'ixp_fe.lang.customer.one' ) ) )
                                    ->fromQuery( $custs , fn ( Customer $model ) => e( $model->name ) )
                                    ->addClass( 'chzn-select' )
                                    ->blockHelp( 'The ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' to create the user for.<br><br>If creating a ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' for your own IXP, then pick the IXP ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' entry.' )
                                    ->disabled( $c ? true : false ) !!}

                                @if( $c )
                                    {!! Former::hidden( 'custid' )->value( $auth->custid ) !!}
                                @endif

                            @else
                                {!! Former::hidden( 'custid' )->value( $auth->custid ) !!}
                            @endif

                            {!! Former::select( 'privs')
                                ->id( 'privs' )
                                ->label( 'Privilege' )
                                ->placeholder( 'Select a privilege' )
                                ->fromQuery( $privs )
                                ->addClass( 'chzn-select' )
                                ->blockHelp( 'The user\'s privileges / access level. See <a target="_blank" href="https://docs.ixpmanager.org/latest/usage/users/#types-of-users">'
                                    . 'the official documentation here</a>.'
                                ) !!}

                            {!! Former::actions(
                                Former::primary_submit( $isAdd ? 'Create' : 'Save Changes' ),
                                Former::secondary_link( 'Cancel' )->href( "" )->id( "btnCancel" ),
                                Former::success_button( 'Help' )->id( 'help-btn' )
                            ) !!}

                        @endif
                    </div>

                    {!! Former::hidden( 'linkCancel' )
                    ->id( "linkCancel" ) !!}

                    {!! Former::close() !!}
                </div>
            </div>

            @if( $isSuperUser && $user )
                <div class="alert alert-danger mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-exclamation-triangle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                If you are sure you want to delete the user:
                            </b>
                            <a class="btn btn-danger me-4" id="btn-delete-{{ $user->id }}" href="{{ route( 'user@delete', [ 'u' => $user->id ] ) }}" title="Delete" data-ixp-confirm="Are you sure you want to delete this user and its {{ $user->customers()->count() }} {{ config( 'ixp_fe.lang.customer.one' ) }} links?" data-ixp-title="Delete User">
                                Delete User
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <div class="alert alert-info mt-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-question-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <p>
                            In previous versions of <b>IXP Manager</b>, administrators had the facility to set a user's password. This
                            has been removed as we believe it to be bad practice - only a user should know their own password. User's
                            can set (and reset) their passwords via their <i>Profile</i> page or using the password reset functionality.
                        </p>
                    </div>
                </div>
            </div>

            <br><br><br>
            <p>
                The <em>created by</em> column indicates how the user was linked to the {{ config( 'ixp_fe.lang.customer.one' ) }}. The information you may see includes:
            </p>
            <ul>
                <li> <em>migration-script:</em> the user originally belonged to this {{ config( 'ixp_fe.lang.customer.one' ) }} in versions of IXP Manager &lt;v5.0 when users where linked 1:1 with {{ config( 'ixp_fe.lang.customer.many' ) }}. </li>
                <li> <em>user:</em> the user was linked to this {{ config( 'ixp_fe.lang.customer.one' ) }} by either a {{ config( 'ixp_fe.lang.customer.one' ) }} admin or a super admin. </li>
                <li> <em>PeeringDB:</em> the user was added via a PeeringDB OAuth login. </li>
            </ul>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'user/edit', 'data' => [ 'url' => route( 'customer-to-user@privs' ) ] ] )
@endsection
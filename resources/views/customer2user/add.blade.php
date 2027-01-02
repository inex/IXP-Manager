@extends( 'layouts/ixpv4' )

@use( 'IXP\Models\Customer' )

@section( 'page-header-preamble' )
    User/Create
@endsection

@section( 'page-header-postamble' )

<div class="btn-group btn-group-sm ms-auto" role="group">
    <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/usage/users/">
        Documentation
    </a>
    <a id="add-user" class="btn btn-white" href="{{ route('user@create-wizard') }}">
        <i class="fa fa-plus"></i>
    </a>
</div>
@endsection

@section( 'content' )
    <div class="card">
        <div class="card-body">
            {!! AlertContainer::html() !!}

            {!! Former::open()->method( 'POST' )
                ->id( 'form' )
                ->action( route( 'customer-to-user@store' ) )
                ->customInputWidthClass( 'col-lg-4 col-sm-6' )
                ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
                ->actionButtonsCustomClass( "grey-box") !!}

            <div class="col-sm-12">
                <div class="alert alert-info " role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-question-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            Select a user on the list below and a privilege to add the user to your member account
                        </div>
                    </div>
                </div>

                <h4 class="mb-2">
                    The following user(s) have been found:<br><br>
                </h4>

                <div class="table-responsive">
                <table id="list-user" class="table table-striped table-hover" width="100%">
                    <thead class="table-light">
                        <tr>
                            <th></th>
                            <th>
                                Name
                            </th>
                            <th>
                                Username
                            </th>
                            <th>
                                Email
                            </th>
                            @if( Auth::user()->isSuperUser() )
                                <th>
                                    Customers
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="cursor-pointer">
                        @if( count( $listUsers ) === 0 )
                            <tr>
                                <td colspan="{{ Auth::user()->isSuperUser() ? 5 : 4 }}">
                                    No users found - check the provided email!
                                </td>
                            </tr>
                        @endif
                        @foreach( $listUsers as $user )
                            <tr>
                                <td>
                                    {!! Former::radios( 'user-' . $user->id )
                                        ->class( 'radio-button ms-3' )
                                        ->label( '' )
                                        ->value( $user->id )
                                        ->id( 'user-' . $user->id ) !!}
                                </td>
                                <td>
                                    {{ $user->name }}
                                </td>
                                <td>
                                    {{ $user->username }}
                                </td>
                                <td>
                                    {{ $user->email }}
                                </td>
                                @if( Auth::user()->isSuperUser() )
                                    <td>
                                        @foreach( $user->customers as $cust )
                                            {{ $cust->name }}<br>
                                        @endforeach
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>

                {!! Former::hidden( 'user_id' )
                    ->id( 'user_id' )
                    ->value( null ) !!}

                {!! Former::select( 'privs' )
                    ->id( 'privs' )
                    ->label( 'Privileges' )
                    ->placeholder( 'Select a privilege' )
                    ->fromQuery( $privs )
                    ->addClass( 'chzn-select' )
                    ->blockHelp( 'The user\'s privileges / access level. See <a target="_blank" href="https://docs.ixpmanager.org/latest/usage/users/#types-of-users">'
                        . 'the official documentation here</a>.'
                    ) !!}

                @if( Auth::user()->isSuperUser() )
                    {!! Former::select( 'customer_id' )
                        ->id( 'customer_id' )
                        ->label( 'Customer' )
                        ->placeholder( 'Select a customer' )
                        ->fromQuery( $custs , fn ( Customer $model ) => e( $model->name ) )
                        ->addClass( 'chzn-select' )
                        ->blockHelp( "The customer to create the user for.<br><br>If creating a customer for your own IXP, then pick the IXP customer entry." )
                        ->disabled( $c ? true : false ) !!}

                    @if( $c )
                        {!! Former::hidden( 'customer_id' )->value( Auth::user()->custid ) !!}
                    @endif

                @endif

                {!! Former::hidden( 'linkCancel' )
                    ->id( "linkCancel" ) !!}

                {!! Former::actions(
                    Former::primary_submit( 'Create User' ),
                    Former::secondary_link( 'Cancel' )->href( '' )->id( "btnCancel" ),
                    Former::success_button( 'Help' )->id( 'help-btn' )
                ) !!}
            </div>

            {!! Former::close() !!}
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'customer2user/add' ] )
@endsection


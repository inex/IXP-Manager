@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Users / Create
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/usage/users/">
            Documentation
        </a>
        <a class="btn btn-white" href="{{ route('user@list') }}">
            <span class="fa fa-table-list"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="card">
        <div class="card-body">
            {!! AlertContainer::html() !!}
            {!! Former::open()->method( 'POST' )
                ->id( 'form' )
                ->action( route( 'user@create-check-email' ) )
                ->customInputWidthClass( 'col-lg-3 col-md-5 col-sm-6' )
                ->customLabelWidthClass( 'col-lg-2 col-md-3 col-sm-4' )
                ->actionButtonsCustomClass( "grey-box") !!}

            <div class="col-sm-12">
                {!! Former::text( 'email' )
                    ->label( 'Email' )
                    ->placeholder( 'name@example.com' )
                    ->blockHelp( "The user's email address." ) !!}
            </div>

            {!! Former::hidden( 'custid' )
                ->value( $custid ) !!}

            {!! Former::hidden( 'cancelBtn' ) !!}

            {!! Former::actions(
                Former::primary_submit( 'Create' ),
                Former::secondary_link( 'Cancel' )->href( $custid ? route( "customer@overview" , [ 'cust' => $custid, 'tab' => 'users' ] ) : route( "user@list" ) ),
                Former::success_button( 'Help' )->id( 'help-btn' )
            ) !!}

            {!! Former::close() !!}
        </div>
    </div>
@endsection
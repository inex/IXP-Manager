@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Start System Validation
@endsection

@section( 'page-header-postamble' )
@endsection

@section( 'content' )
    <div class="col-sm-12">
        <div class="card ">
            <div class="card-body">

                {!! AlertContainer::html() !!}

                {!! Former::open()->method( 'post' )
                    ->action( route ('validation@start-submit' ) )
                    ->customInputWidthClass( 'col-lg-4 col-sm-6' )
                    ->customLabelWidthClass( 'col-lg-2 col-sm-3' )
                    ->actionButtonsCustomClass( "grey-box") !!}

                {!! Former::actions( Former::primary_submit( 'Run Validations' )->id( "validation-start" )->class( "mb-2 mb-sm-0"),
                    Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0")
                ) !!}

                {!! Former::close() !!}
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
@endsection
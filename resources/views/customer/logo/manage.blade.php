@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
@endphp

@if( $isSuperUser )
    @section( 'page-header-preamble' )
        <a href="{{ route( "customer@overview" , [ 'cust' => $c->id ] ) }}" >
            {{ $c->name }}
        </a>
        /
        Manage Logo
    @endsection
@endif

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}

            @if( $logo )
                <div class="row mb-4">
                    <div class="col-md-6 col-sm-12">
                        <h3>Your Existing Logo:</h3>
                    </div>
                    <div class="col-md-6 text-center col-sm-12">
                        <img id="existing-logo" src="{{ url( 'logos/' . $logo->shardedPath() ) }}" class="www80-padding img-fluid ixp-on-light">
                    </div>
                </div>
            @endif

            <p>
                @if( $logo )
                    You have already provided a logo. If you would like to update it, please replace it below.
                @else
                    If you would like your logo displayed on our website, please upload your logo below.
                @endif
            </p>

            <div class="alert alert-info mt-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <b>
                            For best results, your logo must be uploaded as a PNG image with a <u>transparent background</u> that is 80px high and without any margin.
                        </b>
                    </div>
                </div>
            </div>
            <p>
                Any other size will be scaled to 80px high which may affect the quality. We'll add a margin when displaying so you should not include any.
            </p>
            <p>
                If your logo does not conform to these specifications, we may remove it as it will not look appropriate to our website design.
            </p>

            <div class="card">
                <div class="card-body">
                    {!! Former::open()->method( 'POST' )
                        ->action( route ('logo@store' ) )
                        ->enctype( "multipart/form-data" )
                        ->customInputWidthClass( 'col-sm-3' )
                        ->actionButtonsCustomClass( "grey-box")
                        ->addClass( 'col-md-12 mt-4' ) !!}

                    {!! Former::file( 'logo' )
                        ->label( 'Upload a PNG logo' )
                        ->dataIxpDrop( ViewHelper::maxFileUploadSize() )
                        ->accept( 'png' ) !!}

                    {!! Former::actions(
                        Former::primary_submit( 'Upload' )->class( "mb-2 mb-sm-0" ),
                        Former::secondary_link( 'Cancel' )->href( $isSuperUser ? route( "customer@overview" , [ 'cust' => $c->id ] ) : route( "dashboard@index" ) )->class( "mb-2 mb-sm-0" ),
                        $isSuperUser ? Former::success_link( 'Help' )->href( documentation_url( 'usage/customers/#customer-logos' ) )->class( "mb-2 mb-sm-0" ) : ''
                    ) !!}

                    {!! Former::hidden( 'id' )
                        ->value( $c->id ) !!}

                    {!! Former::close() !!}
                </div>
            </div>

            @if( $logo )
                <div class="alert alert-danger mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-exclamation-triangle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex">
                            <b class="me-auto my-auto">
                                Delete your logo ...
                            </b>
                            <a id="btn-delete" class="btn btn-danger me-4 " href="{{ route( "logo@delete" , [ 'id' => $c->id ] ) }}" data-ixp-confirm="Do you really want to delete this logo?" data-ixp-title="Delete Logo">
                                Remove My Logo
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
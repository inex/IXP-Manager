@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Tags /
    <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}">
        {{ $c->getFormattedName() }}
    </a>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}
            @if( $errors->any() )
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif
            @if( $tags->count() )
                <div class="card">
                    <div class="card-body">
                        {!! Former::open()->method( 'POST' )
                            ->action( route ('customer-tag@link', [ 'cust' => $c->id ] ) )
                            ->customInputWidthClass( 'col-sm-6' )
                            ->customLabelWidthClass( 'col-sm-2 col-2' )
                            ->actionButtonsCustomClass( "grey-box") !!}

                        @foreach( $tags as $tag )
                            <div class="row mb-3">
                                <label for="tags" class="col-form-label col-sm-2 col-2"> </label>
                                <div class="col-sm-6 col-md-6 col-lg-8 col-xl-6">
                                    <div class="form-check form-check-inline">
                                        <input id='tag_{{ $tag->id }}' type='checkbox' name='tags[]' {{ $c->tags->contains( 'id', $tag->id ) ? 'checked' : '' }} value='{{ $tag->id }}'>
                                        <label for="tag_{{ $tag->id }}" class="form-check-label">
                                            {!! e( $tag->display_as ) . " (" . e( $tag->tag ) . ")" !!}
                                        </label>
                                    </div>
                                  <small class="form-text text-muted former-help-text">
                                      {{ $tag->description }}
                                  </small>
                                </div>
                            </div>
                        @endforeach

                        {!! Former::actions( Former::primary_submit( 'Save Changes' )->class( "mb-2 mb-sm-0" ),
                            Former::secondary_link( 'Cancel' )->href( route( "customer@overview" , [ 'cust' => $c->id ] ) )->class( "mb-2 mb-sm-0" ),
                            Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
                        ) !!}

                        {!! Former::close() !!}
                    </div>
                </div>
            @else
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-question-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            No {{ config( 'ixp_fe.lang.customer.one' ) }} tags are available.
                            <a class="btn btn-white" href="{{ route( "customer-tag@create" ) }}">
                                Create one
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
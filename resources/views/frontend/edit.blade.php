@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ $feParams->pagetitle }}
        /
    @if( isset( $feParams->customBreadcrumb ) )
        {{ $feParams->customBreadcrumb }}
    @else
        {{ $data[ 'params']['isAdd'] ? 'Create' : 'Edit' }} {{ $feParams->titleSingular }}
    @endif
@endsection

@section( 'page-header-postamble' )
    @if( $data[ 'view' ]['editHeaderPreamble'] )
        @include( $data[ 'view' ]['editHeaderPreamble'] )
    @else
        <div class="btn-group btn-group-sm" role="group">
            @if( isset( $feParams->documentation ) && $feParams->documentation )
                <a target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
                    Documentation
                </a>
            @endif

            @if( !isset( $feParams->readonly ) || !$feParams->readonly )
                @if( Route::has( $feParams->route_prefix . '@list' ) )
                    <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@list') }}">
                        <span class="fa fa-table-list"></span>
                    </a>
                @endif
            @endif
        </div>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}

            @if( $data[ 'view' ]['editPreamble'] )
                @include( $data[ 'view' ]['editPreamble'] )
            @endif
            @include( $data[ 'view' ]['editForm' ] )
            @if( $data[ 'view' ]['editPostamble'] )
                @include( $data[ 'view' ]['editPostamble'] )
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @if( $data[ 'view' ]['editScript'] )
        @include( $data[ 'view' ]['editScript'] )
    @endif
@endsection
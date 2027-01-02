@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    @if( Auth::getUser()->isSuperUser() )
        <a href="{{ route('customer@overview', [ 'cust' => $cust->id ] ) }}">
            {{ $cust->name }}
        </a> ::
    @endif

    Document Store
    :: <a class="tw:font-normal" href="{{ route( 'docstore-c-dir@list', [ 'cust' => $cust, 'dir' => $file->directory ] ) }}">{!! $file->directory ? e( $file->directory->name ) : 'Root Directory' !!}</a>
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ml-auto" role="group">
        <a id="add-file" class="btn btn-white" href="{{ route('docstore-c-file@download', [ 'cust' => $cust, 'file' => $file ] ) }}">
            Download
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}

            <h3 class="tw:mt-4">
              Viewing File: {{ $file->name }}
            </h3>

            <div class="tw:mt-8 tw:border-1 tw:p-5 tw:rounded-lg tw:border-gray-200 tw:bg-gray-100 tw:text-black">
                @if( strtolower( $file->extension() ) === 'md' )
                    {!! clean( @\parsedown( $content ) ) !!}
                @else
                    <pre>{{ trim( $content ) }}</pre>
                @endif
            </div>
        </div>
    </div>
@endsection
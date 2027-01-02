@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    phpinfo()
@endsection

@section( 'content' )

    <iframe id="if-phpinfo"
            style="border: none; height: 100%; width: 100%;"
            src="{{ route( 'phpinfo' ) }}"></iframe>

@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'phpinfo' ] )
@endsection

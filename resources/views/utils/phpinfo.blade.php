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
    <script type="module">
        $( document ).ready(function() {
            $( "#if-phpinfo" ).css( 'height', $('#if-phpinfo,html')[ 0 ].scrollHeight + 'px' )
        });
    </script>
@endsection
{{--
    Load the script of a page: resources/js/pages/{$script}.js.

    $script  e.g. customer/edit
    $data    (optional) what it needs to know, as an array. The script gets it with pageData( 'customer/edit' ): see dom.js.
--}}
@isset( $data )
    <script type="application/json" data-page="{{ $script }}">{!! json_encode( $data, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP ) !!}</script>
@endisset
@vite( "resources/js/pages/{$script}.js" )

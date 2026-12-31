@extends( 'layouts/ixpv4' )

@use( 'IXP\Services\Diagnostics\DiagnosticResult' )

@section( 'page-header-preamble' )
    Diagnostics for <a href="{{ route( 'customer@overview', $customer ) }}">{{ $customer->name }}</a>
@endsection

@section( 'page-header-postamble' )
    <div class="d-flex flex-wrap align-items-center gap-1">
        @foreach( DiagnosticResult::$RESULT_TYPES_TEXT as $type => $text )
            <button type="button" data-status="{{ $type }}" class="result-toggle border-0 {{ DiagnosticResult::$RESULT_TYPES_ICON_STYLE[ $type ] }} {{ in_array( $type, $enabledTypes ) ? '' : 'severity-disabled' }}">
                {{ $text }}
            </button>
        @endforeach
        <a class="btn btn-white btn-sm ms-2" href="{{ request()->url() }}" title="Run again">
            <span class="fa fa-rotate-right"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}

    @foreach( $resultSets as $drs )
        @include( 'diagnostics/result-set', [ 'drs' => $drs, 'heading' => 'h2' ] )
    @endforeach
@endsection

@section( 'scripts' )
<script type="module">
    $( '[data-bs-toggle="popover"]' ).popover();

    /**
     * Show the results of the types that are chosen, and the sets that have any of them (or have no results at all)
     */
    function toggleInformation() {
        $( '.result-toggle' ).each( function() {
            $( `.result-line[data-status="${ $( this ).data( 'status' ) }"]` ).toggleClass( 'd-none', $( this ).hasClass( 'severity-disabled' ) );
        } );

        $( '.result-set' ).each( function() {
            const lines = $( this ).find( '.result-line' );
            $( this ).toggleClass( 'd-none', lines.length > 0 && lines.not( '.d-none' ).length === 0 );
        } );
    }

    $( '.result-toggle' ).on( 'click', function() {
        $( this ).toggleClass( 'severity-disabled' );
        toggleInformation();
    } );

    toggleInformation();
</script>
@endsection

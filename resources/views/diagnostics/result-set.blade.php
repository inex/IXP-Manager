<section class="result-set">
    <{{ $heading }}>
        {{ $drs->suite->name() }}

        <button type="button" class="btn btn-white btn-sm py-0" data-bs-toggle="popover" title="{{ $drs->suite->name() }}" data-bs-content="{{ $drs->suite->description() }}" aria-label="Help">
            <i class="fa fa-info"></i>
        </button>

        @if( $drs->suite->link() )
            <a href="{{ $drs->suite->link() }}" aria-label="Open"><i class="fa fa-circle-arrow-right"></i></a>
        @endif
    </{{ $heading }}>

    @foreach( $drs->results as $r )
        @include( 'diagnostics/result', [ 'r' => $r ] )
    @endforeach

    @foreach( $drs->subsets() as $subset )
        @include( 'diagnostics/result-set', [ 'drs' => $subset, 'heading' => 'h3' ] )
    @endforeach
</section>

{{-- One result. If there is more to say about it, it opens when clicked. --}}
@php
    $more = $r->narrative ? e( $r->narrative ) : ( $r->narrativeHtml ?: '' );
@endphp
<{{ $more ? 'details' : 'div' }} class="result-line" data-status="{{ $r->result }}">
    <{{ $more ? 'summary' : 'div' }}>
        <span class="result-type {{ $r->iconStyle() }}">{{ $r->result() }}</span>
        {!! $r->infoBadge !!}
        <span>{{ $r->name }}</span>
    </{{ $more ? 'summary' : 'div' }}>
    @if( $more )
        <div class="result-more">{!! $more !!}</div>
    @endif
</{{ $more ? 'details' : 'div' }}>

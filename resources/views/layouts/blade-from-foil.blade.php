@extends( 'layouts/ixpv4' )

{{-- Used by ixpv4.foil.php, for the Foil pages of IXPs' own skins. --}}
@foreach( $foilSections as $name => $content )
    @section( $name )
        {!! $content !!}
    @endsection
@endforeach

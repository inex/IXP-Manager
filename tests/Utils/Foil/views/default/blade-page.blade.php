@extends( 'skinned-layout' )
@section( 'content' )
<b>{{ $name }}</b> @include( 'sub/foil-partial' )
@endsection
@section( 'scripts' )
@parent
page script
@endsection

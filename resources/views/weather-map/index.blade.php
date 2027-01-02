@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ $wm[ 'name' ] }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">

            @if( $wm )
                <iframe src="{{ $wm[ 'url' ] }}"
                        frameborder="0"
                        scrolling="yes"
                        width="100%"
                        height="{{ $wm[ 'height' ] }}"
                        style="margin: 0; padding: 0; margin-left: auto; margin-right: auto;"
                ></iframe>
            @endif

            @if( is_array( $wms ) )
                <h3>Available Weathermaps</h3>
                <ul>
                    @foreach( $wms as $id => $wp )
                        <li>
                            <a href="{{ route( 'weathermap' , [ 'id' => $id ] ) }}">
                                {{ $wp[ 'name' ] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
@if( isset($data[ 'params'][ "cs" ]) )
    <div>
        <h2>
            Ports for Console Server: {{ $data[ 'params'][ "css" ][$data[ 'params'][ "cs" ] ][ 'name' ] }}<br><br>
        </h2>
    </div>
@endif
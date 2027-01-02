
{{-- due to how PHP Foil passes data, we reassign this so we can copy and paste normal list code if we want.
see http://www.foilphp.it/docs/DATA/PASS-DATA.html --}}

<tr>

    <td>
        @if( $row['token_identifier'] )
            {{ $row['token_identifier'] }}
        @else
            {!! Str::limit(  e( $row['api_key'] ), 6 ) !!} (<i class="fa fa-exclamation-triangle text-danger"></i> Legacy)
        @endif
        @if( e( $row['description'] ) )
            <br>
            <em>{{ $row['description'] }}</em>
        @endif
    </td>

    <td>
        {{ $row['created_at'] ? Carbon\Carbon::parse( $row['created_at'] ) : '' }}
    </td>
    <td>
        @if( $row['expires'] )
            @php
                $expires = Carbon\Carbon::parse( e( $row['expires'] ) );
            @endphp
            @if( $expires->isPast() )
                <i class="fa fa-exclamation-triangle text-danger"></i>
            @endif
            {{ $expires->format('Y-m-d') }}
        @endif
    </td>

    <td>
        @if( $row['last_seen_at'] )
            {{ $row['last_seen_at'] }}
        @endif

    </td>
    <td>
        {{ $row['last_seen_from'] }}
    </td>
    <td>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white" href="{{ route('api-key@view' , [ 'id' => $row[ 'id' ] ] ) }} " title="View">
                <i class="fa fa-eye"></i>
            </a>
            <a class="btn btn-white" id='e2f-list-edit-{{ $row[ 'id' ] }}' href="{{ route('api-key@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
                <i class="fa fa-pencil"></i>
            </a>
            <a class="btn btn-white" id='e2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                <i class="fa fa-trash"></i>
            </a>
        </div>
    </td>
</tr>
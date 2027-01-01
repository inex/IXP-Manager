
<tr>
    
    <td>
        {{ $row['description'] }}
    </td>

    <td>
        @php
            $expires = Carbon\Carbon::parse( e( $row['expires'] ) );
        @endphp
        @if( $expires->isPast() )
            <i class="fa fa-exclamation-triangle text-danger"></i>
        @endif
        {{ $expires->format('Y-m-d') }}
    </td>
    
    <td>
        {{ $row['last_seen_at'] ? Carbon\Carbon::parse( $row['last_seen_at'] ) : '' }}
    </td>

    <td>
        {{ $row['last_seen_from'] }}
    </td>
    <td>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white" href="{{ route('app-password@view' , [ 'id' => $row[ 'id' ] ] ) }} " title="View">
                <i class="fa fa-eye"></i>
            </a>
            <a class="btn btn-white" href="{{ route('app-password@history' , [ 'id' => $row[ 'id' ] ] ) }} " title="Login History">
                <i class="fa fa-history"></i>
            </a>
            <a class="btn btn-white" id='e2f-list-edit-{{ $row[ 'id' ] }}' href="{{ route('app-password@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
                <i class="fa fa-pencil"></i>
            </a>
            <a class="btn btn-white" id='e2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                <i class="fa fa-trash"></i>
            </a>
        </div>
    </td>
</tr>

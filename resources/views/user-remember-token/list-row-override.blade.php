
{{-- due to how PHP Foil passes data, we reassign this so we can copy and paste normal list code if we want.
see http://www.foilphp.it/docs/DATA/PASS-DATA.html --}}

<tr>
    <td>
        {{ $row['device'] }}
        @if( $row['token'] === $data['session_token'] )
            <span class="badge text-bg-info ms-2">Current</span>
        @endif
    </td>
    <td>
        {{ $row['ip'] }}
    </td>
    <td>
        {{ $row['created_at'] ? \Carbon\Carbon::parse( e( $row['created_at'] ) )->format( 'Y-m-d H:i:s' ) : '' }}
    </td>
    <td>
        {{ $row['expires'] }}
    </td>
    <td>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white" id='d2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                <i class="fa fa-trash"></i>
            </a>
        </div>
    </td>
</tr>

<div class="btn-group btn-group-sm">
    <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
        <i class="fa fa-eye"></i>
    </a>

    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
            <i class="fa fa-pencil"></i>
        </a>
        <a class="btn btn-white" id='d2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}" data-ixp-detail="{{ $feParams->extraDeleteMessage }}">
            <i class="fa fa-trash"></i>
        </a>
    @endif

    <a class="btn btn-white" href="{{ route('customer@list', [ 'reset' => 1, "tag" => $row['id'] ] ) }}" title="List {!! ViewHelper::attr( ucfirst( config( 'ixp_fe.lang.customer.many' ) ) ) !!} with Tag">
        <i class="fa fa-list"></i>
    </a>
</div>

<div class="btn-group btn-group-sm ms-auto" role="group">
    
    @if( isset( $feParams->documentation ) && $feParams->documentation )
        <a target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
            Documentation
        </a>
    @endif
    
    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create') }}">
            <i class="fa fa-plus"></i>
        </a>
    @endif
</div>


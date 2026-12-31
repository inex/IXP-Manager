@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    <a href="{{ route( 'customer@overview', [ 'cust' => $cust->id ] ) }}" >{{ $cust->name }}</a> ::

    @if( $history )
        Patch Panel Port History Files
    @else
        Patch Panel Port Files
    @endif
@endsection

@section( 'page-header-postamble' )
    @if( Auth::check() && Auth::getUser()->isSuperUser() )
        <div class="btn-group btn-group-sm ms-auto" role="group">
            <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/docstore/">
                Documentation
            </a>

            <a id="add-dir" class="btn btn-white" href="{{ route('docstore-c-dir@list', [ 'cust' => $cust ] ) }}"
               data-bs-toggle="tooltip" data-bs-placement="bottom" title="Root Directory"
            >
                <i class="fa fa-home"></i>
            </a>

        </div>
    @endif
@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}
    <div class="docstore">
        <table class="tw:mt-8">
            <tbody>
                @php
                    $i = 0;
                @endphp
                @foreach( $files as $file )

                    <tr class="">
                        <td class="{{ $i ? '' : 'tw:border-t-2' }} icon"></td>
                        <td class="{{ $i ? '' : 'tw:border-t-2' }} icon">
                            <i class="fa fa-lg fa-file tw:inline-block tw:w-full"></i>
                        </td>
                        <td class="{{ $i ? '' : 'tw:border-t-2' }} tw:px-4 tw:w-auto">
                            @if( $history )
                                <a href="{{ route('patch-panel-port@view', [ 'ppp' => $file->patchPanelPortHistory->patchPanelPort->id ] ) . '#ppp-' . $file->patch_panel_port_history_id }}">
                                    {{ $file->name }}
                                </a>
                                <em>({{ $file->patchPanelPortHistory->patchPanelPort->patchPanel->name }})</em>
                            @else
                                <a href="{{ route('patch-panel-port@view', [ 'ppp' => $file->patch_panel_port_id ] ) }}">
                                    {{ $file->name }}
                                </a>
                                <em>({{ $file->patchPanelPort->patchPanel->name }})</em>
                            @endif
                        </td>
                        <td class="{{ $i ? '' : 'tw:border-t-2' }} meta">
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm tw:my-0 tw:py-0" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    &middot;&middot;&middot;
                                </button>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                    <a class="dropdown-item" href="{{ route( 'patch-panel-port-file@download', [ 'file' => $file->id] ) }}">Download</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
                <tr>
                    <td class="top" colspan="7"></td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
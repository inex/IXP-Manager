@extends( 'layouts/ixpv4' )

@php
        $check = Auth::check();
        $isSuperUser = Auth::getUser()->isSuperUser()
   ;
@endphp

@section( 'page-header-preamble' )
    @if( $isSuperUser )
        <a href="{{ route( 'customer@overview', [ 'cust' => $cust->id ] ) }}" >
            {{ $cust->name }}
        </a> :: Document Store
    @else
        <a href="{{ route( 'dashboard@index' ) }}" >
            {{ $cust->name }}
        </a> :: Document Store
    @endif
@endsection

@section( 'page-header-postamble' )
    @if( $check && $isSuperUser )
        <div class="btn-group btn-group-sm ms-auto" role="group">

            <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/docstore/">
                Documentation
            </a>

            <a id="add-dir" class="btn btn-white" href="{{ route('docstore-c-dir@list', [ 'cust' => $cust ] ) }}"
               data-bs-toggle="tooltip" data-bs-placement="bottom" title="Root Directory"
            >
                <i class="fa fa-home"></i>
            </a>

            <a id="add-dir" class="btn btn-white" href="{{ route('docstore-c-dir@create', [ 'cust' => $cust, 'parent_dir_id' => $dir->id ?? null] ) }}"
               data-bs-toggle="tooltip" data-bs-placement="bottom" title="Create Directory"
            >
                <i class="fa fa-plus"></i> <i class="fa fa-folder"></i>
            </a>

            <a id="add-file" class="btn btn-white" href="{{ route('docstore-c-file@upload', [ 'cust' => $cust, 'docstore_customer_directory_id' => $dir ? $dir->id : null ] ) }}"
               data-bs-toggle="tooltip" data-bs-placement="bottom" title="Upload File"
            >
                <i class="fa fa-plus"></i> <i class="fa fa-file"></i>
            </a>

        </div>
    @endif
@endsection

@section( 'content' )

    {!! AlertContainer::html() !!}

    @if( !$dir && !count( $dirs ) && !count( $files ) )
        @include( 'docstore-customer/welcome-customer' )
    @endif

    @if( $dir && $dir->description )
        <div class="card card-body bg-light my-4">
            {!! clean( @\parsedown( $dir->description ) ) !!}
        </div>
    @endif

    <div class="docstore">
        <table class="mt-4">
            <tbody>
                @if( $dir )
                    <tr>
                        <td class="top icon">
                            @if( $dir )
                                <a class="text-body" href="{{ route('docstore-c-dir@list', [ 'cust' => $cust ,'dir' => $dir->parentDirectory ? $dir->parentDirectory->id : null] ) }}">
                                    <i class="fa fa-lg fa-square-caret-left d-inline-block w-100"></i>
                                </a>
                            @endif
                        </td>
                        <td class="top icon">
                            <i class="fa fa-lg fa-folder-open d-inline-block w-100"></i>
                        </td>
                        <td class="top px-3">
                            {{ $dir->name }}
                        </td>
                        <td class="top meta">&nbsp;</td>
                        <td class="top meta">&nbsp;</td>
                        <td class="top meta">&nbsp;</td>
                        <td class="top meta">&nbsp;</td>
                    </tr>

                @else
                    @if( $ppp_files )
                        <tr>
                            <td class="{{ 'top' }} icon"></td>
                            <td class="{{ 'top' }} icon">
                                <i class="fa fa-lg fa-folder d-inline-block w-100"></i>
                            </td>
                            <td class="{{ 'top' }} px-3 py-2">
                                <a href="{{ route('docstore-c-dir@list-patch-panel-port-file', [ 'cust' => $cust  ] ) }}">
                                    Patch Panel Port Files
                                </a>
                            </td>
                            <td class="{{ 'top' }} meta"></td>
                            <td class="{{ 'top' }} meta"></td>
                            <td class="{{ 'top' }} meta">
                            </td>
                        </tr>
                    @endif

                    @if( $isSuperUser && $ppph_files )
                        <tr>
                            <td class="{{ 'top' }} icon"></td>
                            <td class="{{ 'top' }} icon">
                                <i class="fa fa-lg fa-folder d-inline-block w-100"></i>
                            </td>
                            <td class="{{ 'top' }} px-3 py-2">
                                <a href="{{ route('docstore-c-dir@list-patch-panel-port-history-file', [ 'cust' => $cust  ] ) }}">
                                    Patch Panel Port Files History
                                </a>
                            </td>
                            <td class="{{ 'top' }} meta"></td>
                            <td class="{{ 'top' }} meta"></td>
                            <td class="{{ 'top' }} meta">
                            </td>
                        </tr>
                    @endif
                @endif

                @php
                    $i = 0;
                @endphp
                @foreach( $dirs as $i => $subdir )
                    <tr>
                        <td class="{{ $i ? '' : 'top' }} icon"></td>
                        <td class="{{ $i ? '' : 'top' }} icon">
                            <i class="fa fa-lg fa-folder d-inline-block w-100"></i>
                        </td>
                        <td class="{{ $i ? '' : 'top' }} px-3 py-2">
                            <a href="{{ route('docstore-c-dir@list', [ 'cust' => $cust , 'dir' => $subdir[ 'id' ] ] ) }}">
                                {{ $subdir['name'] }}
                            </a>
                        </td>
                        <td class="{{ $i ? '' : 'top' }} meta"></td>
                        <td class="{{ $i ? '' : 'top' }} meta"></td>
                        <td class="{{ $i ? '' : 'top' }} meta">
                            @if( $check && $isSuperUser )
                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm my-0 py-0" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        &middot;&middot;&middot;
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                        <a class="dropdown-item" href="{{ route( "docstore-c-dir@edit", [ 'cust' => $cust, 'dir' => $subdir[ 'id' ] ] ) }}">
                                          Edit
                                        </a>
                                        <a class="dropdown-item btn-delete" data-object-type="dir" href="{{ route('docstore-c-dir@delete', [ 'dir' => $subdir[ 'id' ] ] ) }}">
                                          Delete
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @php
                    $i++;
                @endphp
                @endforeach

                @foreach( $files as $file )
                    <tr>
                        <td class="{{ $i ? '' : 'top' }} icon"></td>
                        <td class="{{ $i ? '' : 'top' }} icon">
                            <i class="fa fa-lg fa-file d-inline-block w-100"></i>
                        </td>
                        <td class="{{ $i ? '' : 'top' }} px-3">
                            <a href="{{ route($file->isViewable() ? 'docstore-c-file@view' : 'docstore-c-file@download', [ 'cust' => $cust, 'file' => $file->id ] ) }}"
                                @if( trim( $file->description ) )
                                    data-bs-toggle="tooltip" data-bs-placement="top" data-bs-html="true" title="{{ clean( @\parsedown( $file->description ) ) }}"
                                @endif>{{ $file->name }}
                            </a>
                        </td>

                        <td class="{{ $i ? '' : 'top' }} meta text-center">
                            @if( $check && $isSuperUser )
                                <span class="badge text-bg-light border fw-normal">
                                    {{ \IXP\Models\User::$PRIVILEGES_ALL[ $file->min_privs ] }}
                                </span>
                            @endif
                        </td>

                        <td class="{{ $i ? '' : 'top' }} meta">
                            <span class="badge text-bg-light border fw-normal">
                                {{ \Carbon\Carbon::parse($file->file_last_updated)->toFormattedDateString() }}
                            </span>
                        </td>

                        <td class="{{ $i ? '' : 'top' }} meta">
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm my-0 py-0" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    &middot;&middot;&middot;
                                </button>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                    @if( $file->isViewable() )
                                        <a class="dropdown-item" href="{{ route( 'docstore-c-file@download', [ 'cust' => $cust, 'file' => $file->id] ) }}">Download</a>
                                    @endif
                                    @if( $check && $isSuperUser )
                                        <a class="dropdown-item btn-meta" href="{{ route( "docstore-c-file-api@info", [ "file" => $file ] ) }}">Metadata</a>
                                    @endif
                                    <a class="dropdown-item" href="#"
                                       onclick="bootbox.alert({ message: 'SHA checksums can be used to check the authenticity / integrity of files.<br><br>{!! $file->sha256 ? "SHA256 checksum: [<code>" . e( $file->sha256 ) . "</code>]" : "there is no sha256 checksum registered for this file." !!}', size: 'large' }); return false;">Show SHA256</a>

                                    @if( $check && $isSuperUser )
                                        <div class="dropdown-divider"></div>
                                        @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\DocstoreCustomerFile::class, 'logSubject') )
                                            <a class="dropdown-item" href="{{ route( 'log@list', [ 'model' => 'DocstoreCustomerFile' , 'model_id' => $file->id ] ) }}">
                                                View logs
                                            </a>
                                        @endif
                                        <a class="dropdown-item" href="{{ route( "docstore-c-file@edit", [ 'cust' => $cust , "file" => $file ] ) }}">Edit</a>
                                        <a class="dropdown-item btn-delete" data-object-type="file" href="{{ route( "docstore-c-file@delete", [ "file" => $file ] ) }}">Delete</a>
                                    @endif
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

    <template id="file-metadata-template">
        <!-- meta-filename -->
        <!-- meta-created-by -->
        <!-- meta-customer -->
        <!-- meta-dspath -->
        <!-- meta-created-at -->
        <!-- meta-last-modified -->
        <!-- meta-size -->
        <div>
            <h4>Metadata for <span id="meta-filename"></span></h4>

            <table class="mt-4">
                <tr class="border-top">
                    <td class="text-end fw-bold p-2">
                        Created By
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-created-by"></span>
                    </td>
                </tr>
                <tr class="border-top">
                    <td class="text-end fw-bold p-2">
                        Customer
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-customer"></span>
                    </td>
                </tr>
                <tr class="border-top">
                    <td class="text-end fw-bold p-2">
                        Path
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-dspath"></span>
                    </td>
                </tr>
                <tr class="border-top">
                    <td class="text-end fw-bold p-2">
                        Created
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-created-at"></span>
                    </td>
                </tr>
                <tr class="border-top">
                    <td class="text-end fw-bold p-2">
                        Last Modified
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-last-modified"></span>
                    </td>
                </tr>
                <tr class="border-top border-bottom">
                    <td class="text-end fw-bold p-2">
                        Size
                    </td>
                    <td class="ps-3 font-monospace small p-2">
                        <span id="meta-size"></span>
                    </td>
                </tr>
            </table>
        </div>
    </template>

@endsection

@section( 'scripts' )
    @include( 'docstore-customer/dir/js/list' )
@endsection
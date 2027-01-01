@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Per-{{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Document Store
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/docstore/">
            Documentation
        </a>
    </div>
@endsection

@section( 'content' )
    @if( Auth::check() && Auth::getUser()->isSuperUser() && !$files->count() )
        @include( 'docstore-customer/welcome' )
    @endif

    {!! AlertContainer::html() !!}

    <div class="docstore">
        <table class="mt-4">
            <tbody>
                @foreach( $files as $file )
                    <tr>
                        <td class="px-3 py-2">
                            <a href="{{ route('docstore-c-dir@list', [ 'cust' => $file->customer ] ) }}">
                                {{ $file->customer->name }}
                            </a>
                        </td>
                        <td class="meta">
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm my-0 py-0" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    &middot;&middot;&middot;
                                </button>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                    <a class="dropdown-item"  href="{{ route( 'docstore-c-dir@delete-for-customer', [ 'cust' => $file->customer ] ) }}" data-ixp-confirm="Do you really want to purge this {{ config( 'ixp_fe.lang.customer.one' ) }}?" data-ixp-title="Delete {{ config( 'ixp_fe.lang.customer.one' ) }}" data-ixp-detail="All directories, subdirectories and all files for this {{ config( 'ixp_fe.lang.customer.one' ) }} will be deleted.">
                                      Purge
                                    </a>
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
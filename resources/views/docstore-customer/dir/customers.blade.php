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
        <table class="tw:mt-8">
            <tbody>
                @foreach( $files as $file )
                    <tr>
                        <td class="tw:px-4 tw:py-2 tw:w-auto">
                            <a href="{{ route('docstore-c-dir@list', [ 'cust' => $file->customer ] ) }}">
                                {{ $file->customer->name }}
                            </a>
                        </td>
                        <td class="meta">
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm tw:my-0 tw:py-0" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    &middot;&middot;&middot;
                                </button>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                    <a class="dropdown-item btn-delete"  href="{{ route( 'docstore-c-dir@delete-for-customer', [ 'cust' => $file->customer ] ) }}">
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

@section( 'scripts' )
    @include( 'docstore-customer/dir/js/customers' )
@endsection
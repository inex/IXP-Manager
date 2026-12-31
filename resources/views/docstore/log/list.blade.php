@extends( 'layouts/ixpv4' )

@php
    $sixmonthsago = now()->subMonths(6)->startOfDay();
@endphp

@section( 'page-header-preamble' )
    Document Store
    / <a class="tw:font-normal" href="{{ route( 'docstore-dir@list', [ 'dir' => $file->directory ] ) }}">{!! $file->directory ? e( $file->directory->name ) : 'Root Directory' !!}</a>
    / {{ $unique ? 'Unique' : 'All' }} Logs
@endsection

@section( 'page-header-postamble' )
    @if( Auth::check() && Auth::user()->isSuperUser() )
        <div class="btn-group btn-group-sm ms-auto" role="group">
            <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/docstore/">
                Documentation
            </a>
        </div>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <h3 class="tw:my-4">
                {{ $unique ? 'Unique' : 'All' }} Downloads for: {{ $file->name }}
                <small class="tw:ml-8 tw:text-sm">
                    [Switch to @if( $unique )
                        <a href="{{ route( 'docstore-log@list', [ 'file' => $file ] ) }}">All Downloads</a>]
                    @else
                        <a href="{{ route( 'docstore-log@unique-list', [ 'file' => $file ] ) }}">Unique Downloads</a>]
                    @endif
                </small>
            </h3>

            @if( $file->created_at < $sixmonthsago )
                <p>
                    <b>Note:</b> This file is more than six months old. As such, all download logs older than six months
                    (except the first / original download) have been expunged.
                </p>
            @endif

            <div class="tw:mt-8">
                <table id="table-logs" class="table collapse table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>
                                Downloaded By
                            </th>
                            @if( $unique )
                                <th>
                                    Downloads
                                </th>
                                <th>
                                    First Downloaded
                                </th>
                                @if( $file->created_at > $sixmonthsago )
                                    <th>
                                        Last Downloaded
                                    </th>
                                @endif
                            @else
                                <th>
                                    Downloaded At
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $logs as $log )
                            <tr>
                                <td>
                                    {!! e( $log->name ) ?? '' !!}
                                    @if( $log->username )
                                        ({{ $log->username }})
                                    @endif
                                </td>
                                @if( $unique )
                                    <td>
                                        {{ $log->downloads }}
                                    </td>
                                    <td>
                                        {{ $log->first_downloaded }}
                                    </td>
                                    @if( $file->created_at > $sixmonthsago )
                                        <td>
                                            {{ $log->first_downloaded !== $log->last_downloaded ? $log->last_downloaded : '' }}
                                        </td>
                                    @endif
                                @else
                                    <td>
                                        {{ $log->created_at }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $( document ).ready( function() {
            $('#table-logs').dataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: false,
                columnDefs: [
                    { responsivePriority: 1, targets: 0 },
                    { responsivePriority: 2, targets: -1 }
                ],
            } ).show();
        });
    </script>
@endsection
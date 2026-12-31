@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    IRRDB Summary
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/irrdb/">
            Documentation
        </a>
    </div>
@endsection

@section( 'content' )

    <div class="alert alert-info mt-4 mb-4" role="alert">
        This page shows the last update times of each {{ config( 'ixp_fe.lang.customer.many' ) }} IRRDB entries.
        Entries are considered stale if they have not been updated in the last 24 hours.
    </div>

    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            <table id="ixpDataTable" class="table table-striped table-bordered collapse" style="width:100%">
                <thead class="table-light">
                    <tr>
                        <th>{{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}</th>
                        <th class="tw:text-center">V4 Prefixes</th>
                        <th class="tw:text-center">V6 Prefixes</th>
                        <th class="tw:text-center">V4 ASNs</th>
                        <th class="tw:text-center">V6 ASNs</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach( $customers_logs as $c )
                        <tr>
                            <td data-sort="{{ $c->abbreviatedName }}">
                                <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}">
                                    {{ $c->abbreviatedName }} (AS{{ $c->autsys }})
                                </a>
                            </td>

                            @foreach( [ 'prefix_v4', 'prefix_v6', 'asn_v4', 'asn_v6' ] as $type )

                                <td class="tw:text-center"
                                        data-sort="{{ !$c->isIPvXEnabled( substr( $type, -1 ) ) ? -1000 : $c?->irrdbUpdateLog?->$type?->timestamp ?? 0 }}">

                                    @if( !$c->isIPvXEnabled( substr( $type, -1 ) ) )

                                        <a class="badge text-bg-secondary">n/a</a>

                                    @else

                                        @if( $c->irrdbUpdateLog === null || $c->irrdbUpdateLog->$type === null )

                                            <a class="badge text-bg-danger"
                                               href="{{ route( 'irrdb@list', [
                                                        'cust' => $c,
                                                        'type' => str_starts_with( $type, 'prefix' ) ? 'prefix' : 'asn',
                                                        'protocol' => str_ends_with( $type, '4' ) ? '4' : '6',
                                               ] ) }}"
                                                >NEVER</a>

                                        @else

                                            <span class="tw:tabular-nums" title="{{ $c->irrdbUpdateLog->$type->format('Y-m-d H:i') }}">
                                                {{ $c->irrdbUpdateLog->$type->diffForHumans() }}
                                            </span>

                                            @if( $c->irrdbUpdateLog->$type->isBefore( now()->subDay() ) )

                                                <a class="badge text-bg-warning"
                                                   href="{{ route( 'irrdb@list', [
                                                       'cust' => $c,
                                                       'type' => str_starts_with( $type, 'prefix' ) ? 'prefix' : 'asn',
                                                       'protocol' => str_ends_with( $type, '4' ) ? '4' : '6',
                                                   ] ) }}"
                                                >STALE</a>

                                            @else

                                                <a href="{{ route( 'irrdb@list', [
                                                    'cust' => $c,
                                                    'type' => str_starts_with( $type, 'prefix' ) ? 'prefix' : 'asn',
                                                    'protocol' => str_ends_with( $type, '4' ) ? '4' : '6',
                                                ] ) }}"> <i class="ms-2 fa fa-circle-arrow-right"></i></a>

                                            @endif

                                        @endif

                                    @endif

                                </td>

                            @endforeach

                        </tr>
                    @endforeach
                </tbody>
            </table>

        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'irrdb/js/summary' )
@endsection
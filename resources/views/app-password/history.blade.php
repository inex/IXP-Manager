@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
@if( isset( $feParams->pagetitle ) )
    {{ $feParams->pagetitle }} - Usage Records
@endif
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        @if( isset( $feParams->documentation ) && $feParams->documentation )
            <a target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
                Documentation
            </a>
        @endif
        <a class="btn btn-white" href="{{ route('app-password@list') }}">
            Back to List
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}
            
            @if( !count( $data[ 'rows' ] ) )
                <div class="alert alert-info" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <b>No usage records for this application-specific password exists.</b>
                        </div>
                    </div>
                </div>
            @else

                <table id="table-list" class="table collapse table-striped" width="100%">
                        <thead class="table-light">
                        <tr>
                            <th>
                                Seen At
                            </th>
                            <th>
                                Seen From
                            </th>
                        </thead>
                    <tbody>
                    @foreach( $data[ 'rows' ] as $idx => $row )
                            <tr>
                                <td>
                                    {{ $row->last_seen_at }}
                                </td>
                                <td>
                                    {{ $row->last_seen_from }}
                                </td>
                            </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
            
        </div>
    </div>
@endsection

@section( 'scripts' )
<script type="module">
    let tableList = $( '#table-list' );
    
    tableList.dataTable({
        stateSave: true,
        stateDuration : DATATABLE_STATE_DURATION,
        responsive: true,
        "aLengthMenu": [ [ 20, 50, 100, 500, -1 ], [ 20, 50, 100, 500, "All" ] ],
    
        columnDefs: [
            { responsivePriority: 1, targets: 0 },
            { responsivePriority: 2, targets: -1 }
        ],
    
        "aoColumns": [
            { 'bSortable': true, "bSearchable": true },
            { 'bSortable': true, "bSearchable": true }
        ]
    }).show();
</script>
@endsection

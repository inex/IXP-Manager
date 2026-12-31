
@include( 'user/js/common' )
@if( !Auth::getUser()->isSuperUser() )
    <script type="module">
        let tableList = $( '#table-list' );

        tableList.show();

        tableList.dataTable({
            stateSave: true,
            stateDuration : DATATABLE_STATE_DURATION,
            responsive: true,
            ordering: false,
            searching: false,
            paging:   false,
            info:   false,
            columnDefs: [
                { responsivePriority: 1, targets: 0 },
                { responsivePriority: 2, targets: -1 }
            ],

            @php
                $count = 0;
            @endphp
            @if( isset( $feParams->listOrderBy ) )
                @foreach( $feParams->listColumns as $col => $cconf )
                    @if( ( !is_array( $cconf ) || !isset( $cconf[ 'display' ] ) || $cconf[ 'display' ] ) && $feParams->listOrderBy == $col )
                        "aaSorting": [[ {!! $count !!}, "{!! isset( $feParams->listOrderByDir ) && $feParams->listOrderByDir == "DESC" ? 'desc' : 'asc' !!}" ]],
                    @endif
                    @php
                        $count++;
                    @endphp
                @endforeach
            @endif

            "aoColumns": [
                @foreach( $feParams->listColumns as $col => $cconf )
                    @if( !is_array( $cconf ) || !isset( $cconf[ 'display' ] ) || $cconf[ 'display' ] )
                        null,
                    @endif
                @endforeach
                @if( !isset( $feParams->hideactioncolumn ) || !$feParams->hideactioncolumn )
                { 'bSortable': false, "bSearchable": false, "sWidth": "150px" }
                @endif
            ]
        });

    </script>

@else

    <script type="module">
        let tableList = $( '#table-list' );

        tableList.show();

        tableList.dataTable({
            stateSave: true,
            stateDuration : DATATABLE_STATE_DURATION,
            responsive: true,

            "aLengthMenu": [ [ 20, 50, 100, 500, -1 ], [ 20, 50, 100, 500, "All" ] ],

            columnDefs: [
                { responsivePriority: 1, targets: 0 },
                { responsivePriority: 2, targets: -1 }
            ],

            @php
                $count = 0;
            @endphp
            @if( isset( $feParams->listOrderBy ) )
                @foreach( $feParams->listColumns as $col => $cconf )
                    @if( ( !is_array( $cconf ) || !isset( $cconf[ 'display' ] ) || $cconf[ 'display' ] ) && $feParams->listOrderBy == $col )
                        "aaSorting": [[ {!! $count !!}, "{!! isset( $feParams->listOrderByDir ) && $feParams->listOrderByDir == "DESC" ? 'desc' : 'asc' !!}" ]],
                    @endif
                    @php
                        $count++;
                    @endphp
                @endforeach
            @endif

            "aoColumns": [
                @foreach( $feParams->listColumns as $col => $cconf )
                    @if( !is_array( $cconf ) || !isset( $cconf[ 'display' ] ) || $cconf[ 'display' ] )
                        null,
                    @endif
                @endforeach
                @if( !isset( $feParams->hideactioncolumn ) || !$feParams->hideactioncolumn )
                { 'bSortable': false, "bSearchable": false, "sWidth": "150px" }
                @endif
            ]
        });
    </script>

@endif


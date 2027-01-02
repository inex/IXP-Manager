<script type="module">
    $(document).ready(function() {
        @if( !isset( $feParams->readonly ) || !$feParams->readonly || isset( $feParams->readonly ) || $feParams->allowDeleteForReadOnly )
            $( '.btn-2f-list-delete' ).click( function( event ) {
                event.preventDefault();
                let url = this.href;
                let html = `<form id="d2f-form-delete" method="POST" action="${url}">
                                    <div>Do you really want to delete this {!! $feParams->nameSingular !!}?</div>
                                    @if( isset( $feParams->extraDeleteMessage ) )<div> {!! $feParams->extraDeleteMessage !!} </div>@endif
                                    <input type="hidden" name="_token" value="{!! csrf_token() !!}">
                                    <input type="hidden" name="_method" value="delete" />
                                </form>`;

                bootbox.dialog({
                    title: "Delete {!! $feParams->titleSingular !!}",
                    message: html,
                    buttons: {
                        cancel: {
                            label: 'Close',
                            className: 'btn-secondary',
                            callback: function () {
                                $('.bootbox.modal').modal('hide');
                                return false;
                            }
                        },
                        submit: {
                            label: 'Delete',
                            className: 'btn-danger',
                            callback: function () {
                                $('#d2f-form-delete').submit();
                            }
                        },
                    }
                });
            });

        @endif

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
        }).show();
    });
</script>
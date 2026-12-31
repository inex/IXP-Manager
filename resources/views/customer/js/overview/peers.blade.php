<script type="module">
    $( '.peers-table').DataTable({
        stateSave: true,
        stateDuration : DATATABLE_STATE_DURATION,
        responsive: true,
        "columns": [
            null,
            null,
            @foreach( $peers[ "vlan" ] as $vlan )
                @if( isset( $peers[ "me" ][ 'vlan_interfaces' ][ $vlan['number'] ] ) )
                    { "orderable": false },
                @endif

            @endforeach
        ]
    });
</script>
<?php
use Illuminate\Support\Js;
?>
<script type="module">
    const input_network   = $( '#network' );
    const originalNetwork = input_network.attr( 'data-original' );
    const btn_delete      = $( '#delete' );

    // Check if the form field has been changed since submitted
    function networkChanged() {
        return input_network.val().trim() !== originalNetwork;
    }

    // Disable the delete button if the network has changed
    input_network
        .on( 'input', function() {
            btn_delete
                .toggleClass( 'disabled', networkChanged() )
                .attr( 'aria-disabled', networkChanged() );
        } )
        .trigger( 'input' ); // Browsers restore edited input on back

    btn_delete.click( function( e ) {
        e.preventDefault();
        // Disallow if the network changed
        if( networkChanged() ) {
            return;
        }

        const form = $( '<form>', { id: 'delete-ips', method: 'POST', action: <?= Js::encode( route( 'ip-address@delete-by-network', [ 'vlan' => $t->vlan->id ] ) ) ?> } )
            .append( $( '<div>' ).text( 'Do you really want to delete these IP addresses?' ) )
            .append( $( '<input>', { type: 'hidden', name: 'network', value: originalNetwork } ) )
            .append( $( '<input>', { type: 'hidden', name: '_method', value: 'DELETE' } ) )
            .append( $( '<input>', { type: 'hidden', name: '_token',  value: <?= Js::encode( csrf_token() ) ?> } ) );

        bootbox.dialog({
            title: "Delete IP addresses",
            message: form,
            buttons: {
                cancel: {
                    label: 'Close',
                    className: 'btn-secondary',
                },
                submit: {
                    label: 'Delete',
                    className: 'btn-danger',
                    callback: function () {
                        form.submit();
                    }
                },
            }
        });
    });
</script>
<script type="module">
    //////////////////////////////////////////////////////////////////////////////////////
    // we'll need these handles to html elements in a few places:

    const protocol  = "{!! ViewHelper::js( $protocol ) !!}";


    $( "#vlan" ).select2({ placeholder: "Select a VLAN..." }).on( 'change', function(e) {
        let vlan = this.value;
        window.location = "{!! url( 'admin/ip-address/list' ) !!}/"+ protocol + '/' + vlan;
    });

    /**
     *  Function to delete an IP address
     */
    $( '.delete-ip' ).click( function( e ) {
        e.preventDefault();
        let url = this.href;
        let html = `<form id="form-delete" method="POST" action="${url}">
                        <div>Do you really want to delete this IP address?</div>
                        <input type="hidden" name="_token" value="{!! csrf_token() !!}">
                        <input type="hidden" name="protocol" value="${protocol}">
                        <input type="hidden" name="_method" value="delete" />
                    </form>`;

        bootbox.dialog({
            message: html,
            title: "Delete IP Address",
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
                        $( '#form-delete' ).submit();
                    }
                },
            }
        });
    });
</script>

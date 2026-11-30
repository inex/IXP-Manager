<script type="module">
    $(document).ready( function() {
        $( '.btn-password-policy' ).click( function( e ) {
            e.preventDefault();
            // aa
            let policy  =   $(this).data('policy');

            let list = $('<ul>');
            policy.forEach((item) => {
                list.append($('<li>').text(item));
            });

            bootbox.dialog({
                title: <?= \Illuminate\Support\Js::from( __( 'Password Policy' ) ) ?>,
                message: list,
                buttons: {
                    cancel: {
                        label: <?= \Illuminate\Support\Js::from( __( 'Close' ) ) ?>,
                        className: 'btn-primary',
                        callback: function () {
                            $('.bootbox.modal').modal('hide');
                            return false;
                        }
                    },
                }
            });
        });
    });
</script>

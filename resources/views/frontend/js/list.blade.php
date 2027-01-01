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


    });
</script>
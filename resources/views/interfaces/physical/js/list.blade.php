@include( 'interfaces/virtual/js/interface' )
<script type="module">
    $(document).ready( function() {
        /**
         * on click event to delete a Physical Interface
         */
        $( '.btn-delete' ).click( function(e){
            e.preventDefault();
            deletePopup( $( this ), 'pi');
        });
    });
</script>
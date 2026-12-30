<?php $this->layout( 'layouts/ixpv4' ); ?>

<?php $this->section( 'page-header-preamble' ) ?>
    Customer / Unread Notes for You</li>
<?php $this->append() ?>

<?php $this->section( 'page-header-postamble' ) ?>
    <?php if( count( $t->notes ) ): ?>
        <form method="POST" action="<?= route( 'customerNotes@readAll' ) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-white">
                Mark All As Read
            </button>
        </form>
    <?php endif;?>
<?php $this->append() ?>

<?php $this->section( 'content' ) ?>
    <div class="row">
        <div class="col-md-12">
            <?= $t->alerts() ?>
            <div class="alert alert-info" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-info-circle fa-2x"></i>
                    </div>
                    <div class="col-sm-12">
                        <?php if( count( $t->notes ) ): ?>
                            The following customers have new or updated notes that you have not seen.
                        <?php else: ?>
                            There are no notes for any customers that you have not seen.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if( count( $t->notes ) ): ?>
                <table class="table table-striped table-responsive-ixp" id="list-table-notes" width="100%">
                    <thead class="thead-dark">
                        <tr>
                            <th>
                                Customer
                            </th>
                            <th>
                                Notes Last Created / Updated
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach( $t->notes as $n ): ?>
                            <tr>
                                <td>
                                    <a href="<?= route( "customer@overview" , [ 'cust' => $n[ 'cid' ], 'tab' => 'notes' ] ) ?>" >
                                        <?= $t->ee( $n[ 'cname' ] ) ?>
                                    </a>
                                </td>
                                <td>
                                    <?= $t->ee( $n[ 'latest' ] ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>
        </div>
    </div>
<?php $this->append() ?>

<?php $this->section( 'scripts' ) ?>
    <script type="module">
        $(document).ready( function() {
            $('.table-responsive-ixp').dataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: true,
                ordering: false,
                searching: false,
                paging:   false,
                info:   false,
            } ).show();
        });
    </script>
<?php $this->append() ?>
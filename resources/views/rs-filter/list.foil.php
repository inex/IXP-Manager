<?php
    /** @var Foil\Template\Template $t */
    $this->layout( 'layouts/ixpv4' );
    $isSuperUser = Auth::getUser()->isSuperUser();
    $isCustUser = Auth::getUser()->isCustUser();
?>

<?php $this->section( 'page-header-preamble' ) ?>
    Route Server Filtering <?= $isSuperUser ? ' for <a href="' . route( 'customer@overview', $t->c ) . '">' . $t->ee( $t->c->name ) . '</a>' : '' ?>
<?php $this->append() ?>

<?php $this->section( 'page-header-postamble' ) ?>
    <?php if( !$isCustUser ): ?>
        <div class="btn-group btn-group-sm" role="group" xmlns="http://www.w3.org/1999/html">
            <a class="btn btn-white" href="<?= route('rs-filter@create', [ "cust" => $t->c->id ] ) ?>">
                <span class="fa fa-plus"></span>
            </a>
        </div>
    <?php endif; ?>
<?php $this->append() ?>

<?php $this->section('content') ?>
    <div class="row">
        <div class="col-md-12">
            <?= $t->alerts() ?>

            <?php if( $isCustUser ): ?>
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="col-sm-12 d-flex">
                            <b class="mr-auto my-auto">
                                As a read-only user, you can only view the rules below and cannot alter them. Please contact a member of your organisation with read/write access.
                            </b>
                        </div>
                    </div>
                </div>
            <?php endif; ?>


            <?php if( $t->in_sync ): ?>
                <div class="alert alert-success mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa <?= $t->rsFilters->count() ? 'fa-check' : 'fa-info-circle' ?> fa-2x"></i>
                        </div>
                        <div class="col-sm-12 d-flex">
                            <b class="mr-auto my-auto">
                                <?= $t->rsFilters->count() ? 'Your filters are in sync with our production configuration.' : 'You have no filters in production.' ?>
                            </b>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-exclamation fa-2x"></i>
                        </div>
                        <div class="col-sm-12 d-flex">
                            <b class="mr-auto my-auto">
                                Your filters are not in sync with our production configuration.<?= $isCustUser ? '' : ' You can continue editing or:' ?>
                            </b>
                            <?php if( !$isCustUser ): ?>
                            <div class="pull-right d-flex">
                                <form id="form-revert" action="<?= route( 'rs-filter@revert', [ 'cust' => $t->c->id ] ) ?>" method="post">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>" />
                                    <button type="submit" class="btn btn-warning mr-4" id="submit-revert"  title="Revert Changes">
                                        Revert
                                    </button>
                                </form>
                                <form id="form-commit" action="<?= route( 'rs-filter@commit', [ 'cust' => $t->c->id ] ) ?>" method="post">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>" />
                                    <button type="submit" class="btn btn-warning mr-4" id="submit-commit"  title="Commit Changes to Production">
                                        Commit
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if( !$t->in_sync ): ?>
                <h3 class="my-4">Staged Rules (Deploy via Commit above)</h3>
            <?php endif; ?>

            <?php if( $t->rsFilters->count() ): ?>
                <table id='<?php if($t->in_sync): ?>production-table-list<?php else: ?>staged-table-list<?php endif; ?>' class="table table-striped table-responsive-ixp-with-header" width="100%">
                    <thead class="thead-dark">
                        <tr>
                            <th>
                                Peer
                            </th>
                            <th>
                                LAN
                            </th>
                            <th>
                                Protocol
                            </th>
                            <th>
                                Advertised Prefix
                            </th>
                            <th>
                                Advertise Action
                            </th>
                            <th>
                                Received Prefix
                            </th>
                            <th>
                                Receive Action
                            </th>
                            <th>
                                Enabled
                            </th>
                            <th>
                                Order
                            </th>
                            <th>
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach( $t->rsFilters as $index => $rsf ):
                            /** @var $rsf \IXP\Models\RouteServerFilter */?>
                            <tr class="<?= $rsf->enabled ?: 'tw:italic tw:line-through' ?>">
                                <td>
                                    <?php if( $isSuperUser ): ?>
                                        <?php if( $rsf->peer ): ?>
                                            <a href="<?= route( 'customer@overview', [ 'cust' => $rsf->peer->id ] ) ?>">
                                                <?= $t->ee( $rsf->peer->name ) ?>
                                            </a>
                                        <?php else: ?>
                                            All
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if( $rsf->peer ): ?>
                                            <?= $t->ee( $rsf->peer->name ) ?>
                                        <?php else: ?>
                                            All
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if( $rsf->vlan ): ?>
                                        <?= $t->ee( $rsf->vlan->name ) ?>
                                    <?php else: ?>
                                        All
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $rsf->protocol() ?>
                                </td>
                                <td>
                                    <?php if( $t->ee( $rsf->advertised_prefix ) ): ?>
                                        <?= $t->ee( $rsf->advertised_prefix ) ?>
                                    <?php else: ?>
                                        *
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $t->ee( $rsf->actionAdvertise() ) ?>
                                </td>
                                <td>
                                    <?php if( $t->ee( $rsf->received_prefix ) ): ?>
                                        <?= $t->ee( $rsf->received_prefix ) ?>
                                    <?php else: ?>
                                        *
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $t->ee( $rsf->actionReceive() ) ?>
                                </td>
                                <td>
                                    <?= $rsf->enabled ? "Yes" : "No" ?>
                                </td>
                                <td>
                                    <?= $rsf->order_by ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a class="btn btn-white" id="view-rsf-<?= $rsf->id ?>" href="<?= route( 'rs-filter@view' , [ 'rsf' =>  $rsf->id ] ) ?>" title="Preview">
                                            <i class="fa fa-eye"></i>
                                        </a>

                                        <?php if( !$isCustUser ): ?>
                                            <a class="btn btn-white" id="edit-rsf-<?= $rsf->id ?>" href="<?= route( 'rs-filter@edit' , [ 'rsf' =>  $rsf->id ] ) ?>" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            <button type="submit" form="form-toggle-enabled-<?= $rsf->id ?>" class="btn btn-white" id="toggle-rsf-<?= $rsf->id ?>" title="<?= $rsf->enabled ? "Disable" : "Enable" ?>">
                                                <i class="fa <?= $rsf->enabled ? "fa-times-circle" : "fa-check-circle" ?>"></i>
                                            </button>
                                            <a class="btn btn-white delete-rsf" id="delete-rsf-<?= $rsf->id ?>" data-object-id="<?=  $rsf->id ?>"  href="<?= route( 'rs-filter@delete' , [ 'rsf' => $rsf->id ]  )  ?>" title="Delete">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                            <button type="submit" name="up" value="1" form="form-change-order-<?= $rsf->id ?>" class="btn btn-white" id="change-rsf-order-up-<?= $rsf->id ?>" title="Move Up" <?= $t->rsFilters->first()->id !== $rsf->id ?: "disabled" ?>>
                                                <i class="fa fa-arrow-up"></i>
                                            </button>
                                            <button type="submit" name="up" value="0" form="form-change-order-<?= $rsf->id ?>" class="btn btn-white" id="change-rsf-order-down-<?= $rsf->id ?>" title="Move Down" <?= $t->rsFilters->last()->id !== $rsf->id ?: "disabled" ?>>
                                                <i class="fa fa-arrow-down"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST" id="form-toggle-enabled-<?= $rsf->id ?>" action="<?= route( "rs-filter@toggle-enable", [ "rsf" => $rsf->id ] ) ?>">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>" />
                                        <input type="hidden" name="enable" value="<?= $rsf->enabled ? 0 : 1 ?>">
                                    </form>

                                    <form method="POST" id="form-change-order-<?= $rsf->id ?>" action="<?= route( "rs-filter@change-order", [ "rsf" => $rsf->id ] ) ?>">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>" />
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="col-sm-12 d-flex">
                            <b class="mr-auto my-auto">
                                <?= $t->in_sync ? 'No route server filters have been defined.' : ( $isCustUser ? 'There are no staged filters.' : 'Commit now to remove all filters from production.' ) ?>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <?php if( !$isCustUser ): ?>
                                    <a class="btn btn-sm btn-white" href="<?= route( "rs-filter@create", [ "cust" => $t->c->id ] ) ?>">
                                        Create Route Filter
                                    </a>
                                <?php endif; ?>
                            </b>
                        </div>
                    </div>
                </div>
            <?php endif; ?>


            <?php if( !$t->in_sync ): ?>
                <h3 class="my-4">Rules in Production</h3>

                <?php if( $t->rsFiltersProd->count() ): ?>
                <?php /// note - we name the ABOVE table production-table-list if the tables are in sync ?>
                    <table id='production-table-list' class="table table-striped table-responsive-ixp-with-header" width="100%">
                        <thead class="thead-dark">
                        <tr>
                            <th>
                                Peer
                            </th>
                            <th>
                                LAN
                            </th>
                            <th>
                                Protocol
                            </th>
                            <th>
                                Advertised Prefix
                            </th>
                            <th>
                                Advertise Action
                            </th>
                            <th>
                                Received Prefix
                            </th>
                            <th>
                                Receive Action
                            </th>
                            <th>
                                Enabled
                            </th>
                            <th>
                                Order
                            </th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach( $t->rsFiltersProd as $index => $rsf ):
                            /** @var $rsf \IXP\Models\RouteServerFilter */?>
                            <tr class="<?= $rsf->enabled ?: 'tw:italic' ?>">
                                <td>
                                    <?php if( $isSuperUser ): ?>
                                        <?php if( $rsf->peer ): ?>
                                            <a href="<?= route( 'customer@overview', [ 'cust' => $rsf->peer->id ] ) ?>">
                                                <?= $t->ee( $rsf->peer->name ) ?>
                                            </a>
                                        <?php else: ?>
                                            All
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if( $rsf->peer ): ?>
                                            <?= $t->ee( $rsf->peer->name ) ?>
                                        <?php else: ?>
                                            All
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if( $rsf->vlan ): ?>
                                        <?= $t->ee( $rsf->vlan->name ) ?>
                                    <?php else: ?>
                                        All
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $rsf->protocol() ?>
                                </td>
                                <td>
                                    <?php if( $t->ee( $rsf->advertised_prefix ) ): ?>
                                        <?= $t->ee( $rsf->advertised_prefix ) ?>
                                    <?php else: ?>
                                        *
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $t->ee( $rsf->actionAdvertise() ) ?>
                                </td>
                                <td>
                                    <?php if( $t->ee( $rsf->received_prefix ) ): ?>
                                        <?= $t->ee( $rsf->received_prefix ) ?>
                                    <?php else: ?>
                                        *
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $t->ee( $rsf->actionReceive() ) ?>
                                </td>
                                <td>
                                    <?= $rsf->enabled ? "Yes" : "No" ?>
                                </td>
                                <td>
                                    <?= $rsf->order_by ?>
                                </td>
                                <td>
                                    <em><?= $rsf->enabled ? '' : "(disabled)" ?></em>
                                </td>
                            </tr>
                        <?php endforeach;?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-success mt-4" role="alert">
                        <div class="d-flex align-items-center">
                            <div class="text-center">
                                <i class="fa fa-check fa-2x"></i>
                            </div>
                            <div class="col-sm-12 d-flex">
                                <b class="mr-auto my-auto">
                                    There are no filters in production.
                                </b>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>




        </div>
    </div>


    <?= $t->insert( 'rs-filter/introduction' ) ?>


<?php $this->append() ?>

<?php $this->section( 'scripts' ) ?>
    <?= $t->insert( 'rs-filter/js/list' ); ?>
<?php $this->append() ?>
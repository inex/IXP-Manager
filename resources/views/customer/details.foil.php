<?php
    /** @var Foil\Template\Template $t */
    $this->layout( 'layouts/ixpv4' );
    $userCheck = Auth::check();
?>

<?php $this->section( 'page-header-preamble' ) ?>
    <?= $t->associates ? 'Associate' : '' ?> <?= $t->ee( ucfirst( config( 'ixp_fe.lang.customer.many' ) ) ) ?>
<?php $this->append() ?>


<?php $this->section('content') ?>
    <div class="row">
        <div class="col-12">
            <?= $t->alerts() ?>

            <table id='customer-list' class="table table-hover ixpm-table">
                <thead class="thead-dark">
                    <tr>
                        <th>
                            <?= $t->ee( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) ?>
                        </th>
                        <th class="tw:hidden tw:md:table-cell">
                            <?= __( 'Joined' ) ?>
                        </th>

                        <?php if( !$t->associates ): ?>
                            <th class="tw:text-right">
                                <?= __( 'ASN' ) ?>
                            </th>
                            <?php if( Auth::check() ): ?>
                                <th class="hidden tw:lg:table-cell">
                                    <?= __( 'Peering Email' ) ?>
                                </th>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach( $t->custs as $c ):
                        /** @var \IXP\Models\Customer $c */
                        ?>
                        <tr>
                            <td>
                                <a href="<?= route ( 'customer@detail' , [ 'cust' => $c->id ] )  ?>">
                                    <?= $t->ee( $c->name ) ?>
                                </a>

                                <?php if( !$t->associates ): ?>
                                    <?php if( $c->peeringpolicy !== \IXP\Models\Customer::PEERING_POLICY_OPEN ): ?>
                                        <span class="tw:hidden tw:lg:inline tw:border-1 tw:p-1 tw:rounded-full tw:float-right tw:text-grey-dark tw:uppercase tw:text-xs">
                                            <?= $t->ee( $c->peeringpolicy ) ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if( $c->in_manrs ): ?>
                                        <a href="https://www.manrs.org/" target="_blank" class="hover:no-underline">
                                            <span class="tw:hidden tw:md:inline tw:border-1 tw:border-green-500 tw:p-1 tw:rounded-full tw:text-green-500 tw:uppercase tw:text-xs tw:mx-3">
                                                <?= __( 'MANRS' ) ?>
                                            </span>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>

                            <td class="tw:font-mono tw:hidden tw:md:table-cell">
                                <?= \Carbon\Carbon::parse( $c->datejoin )->format( 'Y-m-d' ) ?>
                            </td>

                            <?php if( !$t->associates ): ?>
                                <td class="tw:font-mono tw:text-right">
                                    <?php if( $c->in_peeringdb ): ?>
                                        <?php if( Auth::check() ): ?>
                                            <?=  $t->asNumber( $c->autsys, false ) ?>
                                        <?php else: ?>
                                            <a href="https://www.peeringdb.com/asn/<?= $c->autsys ?>" target="_peeringdb">
                                                <?= $c->autsys ?>
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= $c->autsys ?>
                                    <?php endif; ?>
                                </td>

                                <?php if( Auth::check() ): ?>
                                    <td  class="hidden tw:lg:table-cell">
                                        <a href="mailto:<?= $t->ee( $c->peeringemail, "attr" ) ?>">
                                            <?= $t->ee( $c->peeringemail ) ?>
                                        </a>
                                    </td>
                                <?php endif; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach;?>
                <tbody>
            </table>
        </div>
    </div>
<?php $this->append() ?>

<?php $this->section( 'scripts' ) ?>
    <script type="module">
        $(document).ready( function() {
            $( '#customer-list' ).dataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: false,
                "iDisplayLength": 100
            }).show();
        });
    </script>
<?php $this->append() ?>
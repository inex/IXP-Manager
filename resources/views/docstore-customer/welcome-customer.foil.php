<div class="tw:max-w-lg">

    <?php if( Auth::getUser()->isSuperUser() ): ?>
        <h3 class="tw:mb-8">
          Welcome to the <?= $t->ee( ucfirst( config( 'ixp_fe.lang.customer.one' ) ) ) ?> Document Store for <?= $t->ee( $t->cust->name ) ?>
        </h3>

        <p>
            <?= __( 'This is' ) ?> <b><?= __( "IXP Manager's" ) ?></b> <b><u>per-<?= $t->ee( config( 'ixp_fe.lang.customer.one' ) ) ?></u></b> document store allowing
            administrators to upload documents into individual <?= $t->ee( config( 'ixp_fe.lang.customer.one' ) ) ?>-silos.
        </p>

        <p>
            <?= __( 'Files are also sometimes attached to patch panel ports (e.g. LoAs, test results, etc.). Where these exist for this customer, you will find a virtual :patchPanelPortFiles directory below listing all of these for convenience.', [
                'patchPanelPortFiles' => '<em>' . __( 'Patch Panel Port Files' ) . '</em>',
            ] ) ?>
        </p>

        <p>
            <b><?= __( 'For more information, :seeTheDocs.', [
                'seeTheDocs' => '<a target="_blank" href="https://docs.ixpmanager.org/latest/features/docstore/">'
                    . __( 'see the official documentation' ) . '</a>',
            ] ) ?></b>
        </p>

    <?php else: ?>

        <h3 class="tw:mb-8">Welcome To Your Document Store for <?= $t->ee( $t->cust->name ) ?></h3>

        <p>
            If <?= $t->ee( config( 'identity.orgname' ) ) ?> has uploaded any files that are accessible by you then they will appear here.
        </p>

        <p>
            <?= __( 'Files are also sometimes attached to patch panel ports (e.g. LoAs, test results, etc.). Where these exist for you, you will find a virtual :patchPanelPortFiles directory below listing all of these.', [
                'patchPanelPortFiles' => '<em>' . __( 'Patch Panel Port Files' ) . '</em>',
            ] ) ?>
        </p>

        <p>
            <b><?= __( 'For more information, :seeTheDocs.', [
                'seeTheDocs' => '<a target="_blank" href="https://docs.ixpmanager.org/latest/features/docstore/">'
                    . __( 'see the official documentation' ) . '</a>',
            ] ) ?></b>
        </p>
    <?php endif; ?>
</div>
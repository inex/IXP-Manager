<?php if( Auth::getUser()->custid === $this->cust->id ): ?>
    <span id="switch-cust-<?= $this->cust->id ?>" class="dropdown-item active cursor-default">
        <?= $this->ee( $this->cust->name ) ?>
    </span>
<?php else: ?>
    <form method="POST" action="<?= route( 'switch-customer@switch', [ 'cust' => $this->cust->id ] ) ?>">
        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
        <button type="submit" id="switch-cust-<?= $this->cust->id ?>" class="dropdown-item">
            <?= $this->ee( $this->cust->name ) ?>
        </button>
    </form>
<?php endif; ?>

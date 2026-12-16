<a href="<?= route( 'login@logout' ) ?>"
    <?php if ($this->id): ?>id="<?= $this->ee( $this->id ) ?>" <?php endif; ?>
    <?php if ($this->class): ?>class="<?= $this->ee( $this->class ) ?>" <?php endif; ?>
>Logout</a>

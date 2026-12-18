<form method="POST" action="<?= route( 'switch-user@switchBack' ) ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <button type="submit"
            <?php if ($this->id): ?>id="<?= $this->ee( $this->id ) ?>" <?php endif; ?>
            <?php if ($this->class): ?>class="<?= $this->ee( $this->class ) ?>" <?php endif; ?>
    >
        Switch Back
    </button>
</form>
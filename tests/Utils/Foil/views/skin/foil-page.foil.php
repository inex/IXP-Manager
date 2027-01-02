<?php $this->layout( 'foil-layout' ) ?>
<?php $this->section( 'content' ) ?>
[<?= $t->insert( 'blade-partial', [ 'extra' => 'x' ] ) ?>]
[<?= $t->insert( 'sub/foil-partial.foil.php' ) ?>]
[<?= $t->insertif( 'blade-partial' ) ?>]
[<?= $t->insertif( 'no-such-partial' ) ?>]
<?php $this->append() ?>

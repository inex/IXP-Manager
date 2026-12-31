<?php
    /**
     * Used by IXP\Services\FoilEngine when a Blade page extends a layout that is a Foil template, i.e. one from
     * an IXP's own skin: this gives the sections of the Blade page to the layout.
     */
    $this->layout( $t->foilLayout );

    foreach( $t->bladeSections as $name => $section ) {
        $this->section( $name );
        echo $section[ 'content' ];
        $section[ 'keepDefault' ] ? $this->append() : $this->replace();
    }

<?php
    /**
     * The layout for Foil pages, which only the skins of IXPs still have. It gives their sections to the Blade layout,
     * so that there is one layout to maintain.
     */
    $sections = [];

    foreach( [ 'headers', 'page-header-preamble', 'page-header-postamble', 'content', 'scripts' ] as $name ) {
        $sections[ $name ] = $this->supply( $name );
    }

    echo view( 'layouts/blade-from-foil', [ 'foilSections' => $sections ] )->render();
?>

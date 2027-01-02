    # foil import filter of a skin for AS<?= $t->int['autsys'] ?>, IPv<?= $t->router->protocol . "\n" ?>
    if ( bgp_path.len > 1 && net.len < 24 ) then bgp_community.add( (0,<?= $t->int['autsys'] ?>) );

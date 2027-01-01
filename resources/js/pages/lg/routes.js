/**
 * Show the details of a route in the list.
 */
import { on } from '../../dom.js';
import { showRoute } from '../../looking-glass.js';

on( 'click', 'a[data-route-details]', ( event, { href } ) => {
    event.preventDefault();
    showRoute( href );
} );

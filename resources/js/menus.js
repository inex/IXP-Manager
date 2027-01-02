/**
 * Menus in menus, tooltips, and popovers.
 */
import { Popover, Tooltip } from 'bootstrap';
import { all, on } from './dom.js';

// A menu in a menu opens and closes when clicked, and closes the others beside it
on( 'click', '.dropdown-submenu > .submenu', ( event, link ) => {
    event.preventDefault();

    const menu = link.nextElementSibling;
    all( ':scope > .dropdown-submenu > .dropdown-menu', link.parentElement.parentElement )
        .filter( other => other !== menu )
        .forEach( other => other.classList.remove( 'show' ) );
    menu.classList.toggle( 'show' );
} );

// Bootstrap closes the whole menu on any click: not for the above
document.addEventListener( 'hide.bs.dropdown', event => {
    if( event.clickEvent?.target.closest?.( '.dropdown-submenu > .submenu' ) ) {
        event.preventDefault();
    }
} );

// ... and the next time it is opened, those in it are closed
document.addEventListener( 'hidden.bs.dropdown', event => all( '.dropdown-submenu > .dropdown-menu', event.target.parentElement ).forEach( menu => menu.classList.remove( 'show' ) ) );

export function setUpTips( container = document ) {
    all( '[data-bs-toggle="tooltip"]', container ).forEach( element => Tooltip.getOrCreateInstance( element ) );
    all( '[data-bs-toggle="popover"]', container ).forEach( element => Popover.getOrCreateInstance( element ) );
}

setUpTips();

/**
 * Light or dark mode: the choice in the My Account menu, which this browser remembers.
 *
 * layouts/theme.blade.php sets it as a page opens, and has the function that does so.
 */

import { all, on } from './dom.js';

const KEY  = 'ixp-theme';
const dark = matchMedia( '(prefers-color-scheme: dark)' );

function saved() {
    try {
        return localStorage.getItem( KEY ) ?? 'auto';
    } catch {
        return 'auto';
    }
}

function apply() {
    window.ixpApplyTheme?.();

    const theme = saved();
    all( '[data-ixp-theme]' ).forEach( button => {
        button.classList.toggle( 'active', button.dataset.ixpTheme === theme );
        button.setAttribute( 'aria-pressed', button.dataset.ixpTheme === theme );
    } );
}

on( 'click', '[data-ixp-theme]', ( event, button ) => {
    try {
        if( button.dataset.ixpTheme === 'auto' ) {
            localStorage.removeItem( KEY );
        } else {
            localStorage.setItem( KEY, button.dataset.ixpTheme );
        }
    } catch {
        // it cannot be remembered, so there is nothing to apply
    }
    apply();
} );

dark.addEventListener( 'change', apply );                                                       // the computer changes, such as at night
window.addEventListener( 'storage', event => { if( event.key === KEY ) { apply(); } } );        // changed in another tab

// paper is white
window.addEventListener( 'beforeprint', () => document.documentElement.setAttribute( 'data-bs-theme', 'light' ) );
window.addEventListener( 'afterprint', apply );

apply();

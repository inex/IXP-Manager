/**
 * The tabs of the settings.
 */
import { all, on } from '../../dom.js';

on( 'click', '.tabButton', ( event, button ) => {
    all( '.tabButton' ).forEach( other => other.classList.toggle( 'active', other === button ) );
    all( '.tabPanel' ).forEach( panel => panel.classList.toggle( 'active', `#${panel.id}` === button.dataset.target ) );
} );

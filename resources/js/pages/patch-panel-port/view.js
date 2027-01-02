/**
 * The page of a port, with a tab for it and for each time it was used before.
 */
import { Tab } from 'bootstrap';
import { all, on, one } from '../../dom.js';
import { failed, request } from '../../requests.js';

// the address has the tab, to come back to it
const tabs = all( '.nav-tabs a[href^="#ppp-"]' );
tabs.forEach( tab => tab.addEventListener( 'shown.bs.tab', () => {
    window.history.replaceState( null, '', tab.hash );

    // the actions are for the port as it is now
    all( '.extra-action' ).forEach( action => action.classList.toggle( 'disabled', !tab.classList.contains( 'current-ppp' ) ) );
} ) );
const open = tabs.find( tab => tab.hash === window.location.hash );
if( open ) {
    Tab.getOrCreateInstance( open ).show();
}

on( 'click', '.file-toggle-private', async( event, { href, dataset: { objectId: id } } ) => {
    event.preventDefault();
    try {
        const { isPrivate } = await request( href, { method: 'POST' } );
        one( `#file-toggle-private-i-${id}` ).className = `fa fa-${isPrivate ? 'unlock' : 'lock'}`;
        one( `#file-private-state-${id}` ).className    = `fa fa-${isPrivate ? 'lock' : 'unlock'} fa-lg`;
    } catch( error ) {
        failed( 'The file could not be changed. Please try again.', error );
    }
} );

/**
 * The details of a route, in a dialog of the page.
 */
import { closeModal, showModal, spinner } from './dialogs.js';
import { one } from './dom.js';
import { failed, request } from './requests.js';

export async function showRoute( url ) {
    const element = one( '#route-modal' );
    const content = one( '.modal-content', element );

    content.replaceChildren( spinner() );
    showModal( element );
    try {
        content.innerHTML = await request( url );
    } catch( error ) {
        closeModal( element );
        failed( 'The details could not be loaded from the router. Please try again.', error );
    }
}

/**
 * The details of a route, in a dialog of the page.
 */
import { Modal } from 'bootstrap';
import { spinner } from './dialogs.js';
import { one } from './dom.js';
import { failed, request } from './requests.js';

export async function showRoute( url ) {
    const element = one( '#route-modal' );
    const content = one( '.modal-content', element );
    const modal   = Modal.getOrCreateInstance( element );

    content.replaceChildren( spinner() );
    modal.show();
    try {
        content.innerHTML = await request( url );
    } catch( error ) {
        modal.hide();
        failed( 'The details could not be loaded from the router. Please try again.', error );
    }
}

/**
 * Change the privilege of a user for one of their customers. This is saved at once.
 */
import { notice, on, one, pageData } from '../../dom.js';
import { clearFeedback, showFeedback } from '../../forms.js';
import { failed, request } from '../../requests.js';

const { url } = pageData( 'user/edit' );

on( 'change', '.privs', async( event, select ) => {
    clearFeedback( select );
    one( '#extra-message' ).replaceChildren();

    try {
        const { success, message, extraMessage } = await request( url, { method: 'POST', data: { id: select.dataset.objectId, privs: select.value } } );
        showFeedback( select, success, message );
        if( extraMessage ) {
            one( '#extra-message' ).append( notice( 'warning', extraMessage ) );
        }
    } catch( error ) {
        failed( 'The privilege could not be changed. Please try again.', error );
    }
} );

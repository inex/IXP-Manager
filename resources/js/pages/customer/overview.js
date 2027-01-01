/**
 * The peers of a customer take a while, and are loaded when the page is open.
 */
import { one, pageData } from '../../dom.js';
import { setUpLists } from '../../lists.js';
import { request } from '../../requests.js';

try {
    const { success, htmlFrag } = await request( pageData( 'customer/overview' ).peersUrl );
    if( success && htmlFrag.trim() === '' ) {
        one( '.peers-tab' )?.remove(); // they have none
    } else if( success ) {
        one( '#peers' ).innerHTML = htmlFrag;
        setUpLists();
    }
} catch( error ) {
    console.error( error );
}

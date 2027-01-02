/**
 * The overview of a customer.
 */
import { one, pageData } from '../../dom.js';
import { setUpLists } from '../../lists.js';
import { request } from '../../requests.js';

const { overviewUrl, peersUrl } = pageData( 'customer/overview' );

// The address follows the tab, so that it opens again on refresh, on going back, and after a form that was opened from it
document.addEventListener( 'shown.bs.tab', ( { target } ) => {
    if( target.closest( '.card-header-tabs' ) ) {
        history.replaceState( history.state, '', `${overviewUrl}/${target.hash.slice( 1 )}` );
    }
} );

// The peers take a while, and are loaded when the page is open
try {
    const { success, htmlFrag } = await request( peersUrl );
    if( success && htmlFrag.trim() === '' ) {
        one( '.peers-tab' )?.remove(); // they have none
    } else if( success ) {
        one( '#peers' ).innerHTML = htmlFrag;
        setUpLists();
    }
} catch( error ) {
    console.error( error );
}

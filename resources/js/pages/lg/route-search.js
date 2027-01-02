/**
 * Look for a route in a table or a protocol of the router.
 */
import { on, one, pageData } from '../../dom.js';
import { setOptions } from '../../dropdowns.js';
import { showRoute } from '../../looking-glass.js';

const { url, tables, protocols, masters } = pageData( 'lg/route-search' );
const from = one( '#source' );
let kind   = 'table';

function choices() {
    const names = ( kind === 'table' ? tables : protocols ).toSorted();
    setOptions( from, names.map( name => ( { value: name, text: name } ) ), kind === 'table' ? masters.find( name => names.includes( name ) ) ?? names[ 0 ] : names[ 0 ] );
}
choices();

on( 'change', 'input[name="source_selector"]', ( event, { value } ) => {
    kind = value;
    choices();
} );

on( 'click', '#submit', async( event, button ) => {
    event.preventDefault();

    const search = one( '#net' ).value.trim();
    if( search === '' ) {
        return;
    }
    const [ network, length = network.includes( ':' ) ? 128 : 32 ] = search.split( '/' );

    button.disabled = true;
    await showRoute( [ url, network, length, kind, from.value ].map( ( part, i ) => i ? encodeURIComponent( part ) : part ).join( '/' ) );
    button.disabled = false;
} );

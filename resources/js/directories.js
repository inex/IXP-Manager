/**
 * Dropdowns with what IX-F or PeeringDB have, which is loaded when the page is open.
 */
import { setOptions } from './dropdowns.js';
import { notice, one } from './dom.js';
import { request } from './requests.js';

/**
 * @param {Element} select
 * @param {{ url: string, chosen: ?number, item: string, source: string }} options for example "IXP" from "PeeringDB"
 * @param {function( Object ): { value: *, text: string }} option of each that is in the directory
 *
 * @returns {Promise<void>} when it has finished, also if it did not work
 */
export async function loadDirectory( select, { url, chosen, item, source }, option ) {
    const choose = { value: '', text: `Choose the matching ${source} ${item}...` };

    try {
        const found = Object.values( await request( url ) ).map( option );
        setOptions( select, [ choose, ...found ], chosen );
    } catch( error ) {
        console.error( error );

        // keep what was chosen before
        setOptions( select, chosen ? [ choose, { value: chosen, text: `${source} ${item} ID: ${chosen}` } ] : [ { value: '', text: 'AJAX / API Error' } ], chosen );
        select.disabled = !chosen;

        one( '#form' ).prepend( notice( 'danger', `We could not load the list from ${source}. This is usually a transient network / service issue and should work
            again at a later stage. Please try again later and set the ${source} ${item}.` ) );
    }
}

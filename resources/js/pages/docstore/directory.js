/**
 * A directory cannot be moved into itself.
 */
import { one, pageData } from '../../dom.js';
import { refreshDropdown } from '../../dropdowns.js';

const parents = one( '#parent_dir_id' );
const itself  = [ ...parents.options ].find( ( { value } ) => value === String( pageData( 'docstore/directory' ).id ) );
if( itself ) {
    itself.disabled = true;
    refreshDropdown( parents );
}

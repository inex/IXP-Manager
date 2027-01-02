/**
 * A private VLAN is not in the IX-F export.
 */
import { one } from '../../dom.js';

const isPrivate = one( '#private' );
const inExport  = one( '#export_to_ixf' );

if( isPrivate.checked ) {
    inExport.checked  = false;
    inExport.disabled = true;
}

isPrivate.addEventListener( 'change', () => {
    inExport.checked  = !isPrivate.checked;
    inExport.disabled = isPrivate.checked;
} );

/**
 * A document is called what its file is, if it has no name yet.
 */
import { one } from '../../dom.js';

one( '#uploadedFile' ).addEventListener( 'change', ( { target } ) => {
    one( '#name' ).value ||= target.files[ 0 ]?.name ?? '';

    // the checksum of the file that is replaced
    if( one( '#sha256' )?.disabled ) {
        one( '#sha256' ).disabled = false;
        one( '#sha256' ).value    = '';
    }
} );

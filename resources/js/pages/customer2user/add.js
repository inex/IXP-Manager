/**
 * Choose a user from the list, with a click anywhere in its row.
 */
import { all, on, one } from '../../dom.js';

on( 'click', '#list-user tr', ( event, row ) => {
    const radio = one( 'input[type=radio]', row );
    if( radio ) {
        all( '#list-user input[type=radio]' ).forEach( other => other.checked = other === radio );
        one( '#user_id' ).value = radio.value;
    }
} );

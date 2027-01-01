/**
 * The billing address is often the registered one.
 */
import { choose } from '../../dropdowns.js';
import { on, one } from '../../dom.js';

on( 'click', '#copy-address', () => {
    Object.entries( { address1: 'billingAddress1', address2: 'billingAddress2', address3: 'billingAddress3', townCity: 'billingTownCity', postcode: 'billingPostcode' } )
        .forEach( ( [ from, to ] ) => one( `#${to}` ).value = one( `#${from}` ).value );
    choose( one( '#billingCountry' ), one( '#country' ).value );
} );

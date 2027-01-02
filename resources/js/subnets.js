/**
 * Check the IPv4 subnets in a form, e.g. 192.0.2.0/31.
 */
import { Address4 } from 'ip-address';
import { on } from './dom.js';
import { clearFeedback, showFeedback } from './forms.js';

export const isSubnet = text => text.includes( '/' ) && Address4.isValid( text );

/** The one after it, of the same size */
export function nextSubnet( text ) {
    const subnet = new Address4( text );
    const next   = Address4.fromBigInt( subnet.endAddress().bigInt() + 1n );

    return `${next.correctForm()}/${subnet.subnetMask}`;
}

on( 'focusout', 'input.subnet', ( event, input ) => {
    const subnet = input.value.trim();
    if( subnet === '' ) {
        clearFeedback( input );
    } else {
        showFeedback( input, isSubnet( subnet ), `The subnet is ${isSubnet( subnet ) ? '' : 'not '}valid` );
    }
} );

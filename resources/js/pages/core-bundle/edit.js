/**
 * Change a core bundle and its links, or add a link.
 */
import { all, notice, on, one, show } from '../../dom.js';
import { choose } from '../../dropdowns.js';
import { isSubnet } from '../../subnets.js';

/** Say what is wrong, in place of sending the form */
function refuse( event, area, text ) {
    event.preventDefault();
    area.replaceChildren( notice( 'danger', text ) );
    area.scrollIntoView( { behavior: 'smooth', block: 'center' } );
}

function checkSubnets( event, inputs, area ) {
    const wrong = inputs.find( ( { value } ) => value !== '' && !isSubnet( value ) );
    if( wrong ) {
        refuse( event, area, `The subnet ${wrong.value} is not valid!` );
    }
}

on( 'submit', '#core-bundle-form', event => checkSubnets( event, all( '#ipv4_subnet' ), one( '#message-cb' ) ) );
on( 'submit', '#core-link-form', ( event, form ) => checkSubnets( event, all( '.subnet-cl', form ), one( '#message-cl' ) ) );

// --- a new link, with the first free ports

const SIDES = [ 'a', 'b' ];

on( 'change', 'select.sp-dd', ( event, { dataset, value } ) => one( `#hidden-sp-${dataset.value}-${dataset.id}` ).value = value );

on( 'click', '#btn-create-cl', ( event, button ) => {
    show( one( '#core-links-area' ) );
    button.disabled = true;
    SIDES.map( side => one( `#sp-${side}-1` ) ).forEach( select => choose( select, select.options[ 1 ]?.value ) );
} );

on( 'click', '#new-core-links-submit-btn', event => {
    const area = one( '#message-new-cl' );
    area.replaceChildren();
    if( SIDES.some( side => one( `#sp-${side}-1` ).value === '' ) ) {
        refuse( event, area, 'You need to select switch ports.' );
    } else {
        checkSubnets( event, all( '#cl-subnet-1' ), area );
    }
} );

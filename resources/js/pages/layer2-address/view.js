/**
 * Show a MAC address in its different formats, to copy one.
 */
import { Modal, Tooltip } from 'bootstrap';
import { all, make, on, one } from '../../dom.js';

const grouped = ( mac, size, separator ) => mac.match( new RegExp( `.{1,${size}}`, 'g' ) ).join( separator );
const button  = () => one( '#notes-modal-btn-case' );
let upperCase = false;

function applyCase() {
    all( '.mac-input' ).forEach( input => input.value = upperCase ? input.value.toUpperCase() : input.value.toLowerCase() );
    button().lastChild.textContent = upperCase ? ' Lowercase' : ' Uppercase';
}

on( 'click', '.btn-view-l2a', ( event, { dataset: { objectMac: mac } } ) => {
    event.preventDefault();
    one( '#mac' ).value      = mac;
    one( '#macComma' ).value = grouped( mac, 2, ':' );
    one( '#macDot' ).value   = grouped( mac, 4, '.' );
    one( '#macDash' ).value  = grouped( mac, 2, '-' );
    applyCase();
    Modal.getOrCreateInstance( one( '#notes-modal' ) ).show();
} );

on( 'click', '#notes-modal-btn-case', () => {
    upperCase = !upperCase;
    applyCase();
} );

/** Browsers only have navigator.clipboard for sites with https */
async function copy( text ) {
    if( navigator.clipboard ) {
        await navigator.clipboard.writeText( text );
        return;
    }

    const area = make( 'textarea', { class: 'visually-hidden' } );
    area.value = text;
    ( one( '.modal.show' ) ?? document.body ).append( area ); // (an open dialog keeps the focus)
    area.select();
    document.execCommand( 'copy' );
    area.remove();
}

on( 'click', '.btn-copy', async( event, button ) => {
    event.preventDefault();
    const { clipboardTarget: target, clipboardText: text } = button.dataset;
    await copy( target ? one( target ).value : text );

    const tooltip = Tooltip.getOrCreateInstance( button, { title: 'Copied!', trigger: 'manual', placement: 'bottom' } );
    tooltip.show();
    setTimeout( () => tooltip.hide(), 1000 );
} );

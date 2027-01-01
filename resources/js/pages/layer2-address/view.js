/**
 * Show a MAC address in its different formats, to copy one.
 */
import { Modal, Tooltip } from 'bootstrap';
import ClipboardJS from 'clipboard';
import { all, on, one } from '../../dom.js';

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

new ClipboardJS( '.btn-copy' ).on( 'success', ( { trigger } ) => {
    const tooltip = Tooltip.getOrCreateInstance( trigger, { title: 'Copied!', trigger: 'manual', placement: 'bottom' } );
    tooltip.show();
    setTimeout( () => tooltip.hide(), 1000 );
} );

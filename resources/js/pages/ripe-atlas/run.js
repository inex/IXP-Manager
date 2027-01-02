/**
 * Choose the customers for a run, and when it is.
 */
import { all, on, one, pageData, show } from '../../dom.js';

on( 'change', '#select-all', ( event, { checked } ) => all( '.cust-checkbox' ).forEach( checkbox => checkbox.checked = checked ) );

on( 'click', '.label-cust', ( event, label ) => {
    const checkbox = one( '[type=checkbox]', label.closest( 'td, th' ) );
    if( checkbox && event.target !== checkbox ) {
        checkbox.checked = !checkbox.checked;
    }
} );

const when = one( '#scheduled_at' );
const followWhen = () => show( one( '#scheduled_at_area' ), when.value === pageData( 'ripe-atlas/run' ).atDateTime );
if( when?.matches( 'select' ) ) {
    when.addEventListener( 'change', followWhen );
    followWhen();
}

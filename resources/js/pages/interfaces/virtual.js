/**
 * A virtual interface, and what is on it.
 */
import { all, on, one, pageData, show } from '../../dom.js';
import { openDialog } from '../../dialogs.js';
import { setUpDropdowns } from '../../dropdowns.js';

const { duplicateUrl } = pageData( 'interfaces/virtual' );

// the advanced options are only shown if they are used, and are next to what can do damage
let isAdvanced = [ 'name', 'description', 'channelgroup', 'mtu' ].some( id => document.getElementById( id ).value !== '' );
function showAdvanced() {
    show( one( '#advanced-area' ), isAdvanced );
    all( '[id^="delete-vi-"]' ).forEach( button => show( button, isAdvanced ) );
}
on( 'click', '#advanced-options', event => {
    event.preventDefault();
    isAdvanced = !isAdvanced;
    showAdvanced();
} );
showAdvanced();

on( 'click', '.btn-duplicate-vli', async( event, { dataset: { objectId: id } } ) => {
    event.preventDefault();

    const content = one( '#duplicate-vli' ).content.cloneNode( true );
    const vlan    = one( 'select', content );
    const dialog  = openDialog( {
        title: 'Duplicate the VLAN Interface',
        body: content,
        buttons: [ { label: 'Close', type: 'cancel' }, { label: 'Duplicate', value: true, style: 'primary', type: 'accept' } ],
    } );
    setUpDropdowns( dialog.body );

    if( await dialog.answer && vlan.value !== '' ) {
        window.location.href = `${duplicateUrl}/${id}/to/${vlan.value}`;
    }
} );

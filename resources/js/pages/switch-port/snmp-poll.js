/**
 * Change the ports that were found on a switch: one, or all that are ticked.
 */
import { tell } from '../../dialogs.js';
import { all, make, on, one, pageData } from '../../dom.js';
import { failed, request } from '../../requests.js';

const { typeUrl, statusUrl, deleteUrl } = pageData( 'switch-port/snmp-poll' );

function tick( checkbox, checked ) {
    checkbox.checked = checked;
    checkbox.closest( 'tr' ).classList.toggle( 'table-active', checked );
}

on( 'change', '.sp-checkbox', ( event, checkbox ) => tick( checkbox, checkbox.checked ) );
on( 'change', '#select-all', ( event, { checked } ) => all( '.sp-checkbox' ).forEach( checkbox => tick( checkbox, checked ) ) );
on( 'click', '#checkbox-reverse', () => all( '.sp-checkbox' ).forEach( checkbox => tick( checkbox, !checkbox.checked ) ) );

/** Change all ports that are ticked, and load the page again to see the result: false if there are none */
async function changeTicked( url, method, data, problem ) {
    const ids = all( '.sp-checkbox:checked' ).map( ( { value } ) => value );
    if( ids.length === 0 ) {
        tell( 'Error', 'You have to select at least 1 port to do this action!' );
        return false;
    }

    all( '.input-sp-action' ).forEach( action => action.classList.add( 'disabled' ) );
    all( '#shared-type, [id^="port-type-"]' ).forEach( select => select.disabled = true );
    one( '#loading' ).classList.add( 'loader' );
    try {
        await request( url, { method, data: { ...data, spid: ids } } );
        window.location.reload();
    } catch( error ) {
        await failed( problem, error );
        window.location.reload();
    }
}

on( 'change', '#shared-type', async( event, select ) => {
    if( select.value && await changeTicked( typeUrl, 'POST', { type: select.value, returnMessage: 1 }, 'Could not update port type(s). API / AJAX / network error' ) === false ) {
        select.value = '';
    }
} );

on( 'click', '#poll-group-active, #poll-group-inactive', ( event, { id } ) => {
    event.preventDefault();
    changeTicked( statusUrl, 'POST', { active: id === 'poll-group-active' ? 1 : 0 }, 'Could not change switch port(s) status' );
} );

on( 'click', '#poll-group-delete', event => {
    event.preventDefault();
    changeTicked( deleteUrl, 'DELETE', {}, 'Could not delete switch ports' );
} );

on( 'change', 'select[id^="port-type-"]', async( event, select ) => {
    const id    = select.id.replace( 'port-type-', '' );
    const state = one( `#port-type-state-${id}` );
    state.replaceChildren();
    state.classList.add( 'spinner-border' );
    try {
        const { success } = await request( typeUrl, { method: 'POST', data: { type: select.value, spid: [ id ], returnMessage: 0 } } );
        state.replaceChildren( make( 'i', { class: success ? 'fa fa-check text-success' : 'fa fa-times text-danger' } ) );
    } catch( error ) {
        failed( 'Could not update port type(s). API / AJAX / network error', error );
    }
    state.classList.remove( 'spinner-border' );
} );

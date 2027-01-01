/**
 * Ask other members to peer, and keep notes about it. Both are in one dialog, with a form from the server.
 */
import { ask, closeModal, openDialog, showModal, spinner } from '../../dialogs.js';
import { all, on, one, pageData, show } from '../../dom.js';
import { clearFeedback, showFeedback } from '../../forms.js';
import { offerHeading } from '../../note-heading.js';
import { failed, request } from '../../requests.js';

const { heading, formUrl, notesUrl, sendUrl } = pageData( 'peering-manager/index' );

const dialog  = one( '#modal-peering-request' );
const buttons = all( '.btn-footer-modal', dialog );
const enable  = isEnabled => buttons.forEach( button => button.disabled = !isEnabled );
const field   = id => one( `#${id}`, dialog );

async function openForm( peer, form ) {
    one( '#peering-modal-label' ).textContent = form === 'email' ? 'Send Peering Request by Email' : `Peering Notes for ${one( `#peer-name-${peer}` ).textContent.trim()}`;
    one( '#peering-modal-body' ).replaceChildren( spinner() );
    buttons.forEach( button => show( button, false ) );
    enable( true );
    showModal( dialog );

    try {
        const { success, htmlFrag } = await request( formUrl, { method: 'POST', data: { peerid: peer, form } } );
        if( success ) {
            one( '#peering-modal-body' ).innerHTML = htmlFrag;
            all( `.btn-footer-modal-${form}`, dialog ).forEach( button => show( button ) );
            if( form === 'note' ) {
                offerHeading( field( 'peering-manager-notes' ), heading );
            }
        }
    } catch( error ) {
        closeModal( dialog );
        failed( 'The form could not be loaded. Please try again.', error );
    }
}

on( 'click', '.peering-request', async( event, { dataset: { objectId: peer, days } } ) => {
    event.preventDefault();

    if( days >= 0 && days < 30 ) {
        const when = { 0: 'today', 1: 'yesterday' }[ days ] ?? `${days} days ago`;
        if( !await ask( 'Peering Request', `Are you sure you want to send a peering request to this member? You already sent one ${when}.` ) ) {
            return;
        }
    }
    openForm( peer, 'email' );
} );

on( 'click', '.peering-note', ( event, { dataset } ) => {
    event.preventDefault();
    openForm( dataset.objectId, 'note' );
} );

/** @returns {Promise<boolean>} if it worked: the dialog is then closed, and what the server answers is shown */
async function send( url, data ) {
    enable( false );
    try {
        const { error, message } = await request( url, { method: 'POST', data } );
        if( !error ) {
            await closeModal( dialog );
        }
        openDialog( { title: error ? 'Error' : 'Success', body: message, buttons: [ { label: 'Close', style: 'primary', type: 'accept' } ] } );

        return !error;
    } catch( error ) {
        if( error.errors ) {
            Object.entries( error.errors ).forEach( ( [ id, [ message ] ] ) => showFeedback( field( id ), false, message ) );
        } else {
            failed( 'This could not be sent. Please try again.', error );
        }

        return false;
    } finally {
        enable( true );
    }
}

on( 'click', '#modal-peering-notes-save', async() => {
    const peer = field( 'peerid' ).value;
    if( await send( notesUrl, { peerid: peer, notes: field( 'peering-manager-notes' ).value } ) ) {
        one( `#peering-notes-icon-${peer}` ).style.color = 'black';
    }
} );

on( 'click', '.btn-footer-modal-email', async( event, { dataset: { how } } ) => {
    const peer   = field( 'peerid' ).value;
    const fields = [ 'to', 'cc', 'bcc', 'subject', 'message' ];
    fields.forEach( id => clearFeedback( field( id ) ) );

    const sent = await send( sendUrl, {
        ...Object.fromEntries( fields.map( id => [ id, field( id ).value ] ) ),
        peerid:   peer,
        marksent: how === 'marksent' ? 1 : 0,
        sendtome: how === 'sendtome' ? 1 : 0,
    } );
    if( sent && how !== 'sendtome' ) {
        one( `#peering-request-${peer}` ).dataset.days = 0;
        one( `#peering-request-icon-${peer}` ).className = 'fa fa-rotate-right';
        one( `#peering-notes-icon-${peer}` ).className   = 'fa fa-star';
    }
} );

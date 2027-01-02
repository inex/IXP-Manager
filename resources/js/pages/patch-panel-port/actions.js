/**
 * What can be done with a port of a patch panel, from the lists and from its own page.
 */
import { Tab } from 'bootstrap';
import { ask, closeModal, showModal } from '../../dialogs.js';
import { make, on, one, pageData, show } from '../../dom.js';
import { setChoice } from '../../dropdowns.js';
import { offerHeading } from '../../note-heading.js';
import { failed, request, submitForm } from '../../requests.js';
import { uploadFiles } from '../../uploads.js';

const { heading, portUrl, notesUrl, fileUrl, maxSize } = pageData( 'patch-panel-port/actions' );

const ACTIONS = { 'btn-edit-notes': 'edit-notes', 'btn-set-connected': 'set-connected', 'btn-request-cease': 'request-cease', 'btn-set-ceased': 'set-ceased' };

const field         = name => one( `#notes-modal-body-${name}` );
const confirmButton = () => one( '#notes-modal-btn-confirm' );

let current = null; // the port in the dialog, and what to do with it
let stopHeadings = [];

// --- the dialog with the notes, and what else is asked for

on( 'click', Object.keys( ACTIONS ).map( name => `.${name}` ).join(), async( event, link ) => {
    event.preventDefault();
    const action = ACTIONS[ Object.keys( ACTIONS ).find( name => link.classList.contains( name ) ) ];

    let port;
    try {
        port = await request( `${portUrl}/${link.dataset.objectId}` );
    } catch( error ) {
        failed( 'The details of the port could not be loaded. Please try again.', error );
        return;
    }

    const isConnecting = action === 'set-connected';
    current = { port, action, url: link.href, hasStatus: isConnecting && !!port.switch_port_id };

    show( field( 'intro' ), [ 'request-cease', 'set-ceased' ].includes( action ) );
    show( field( 'intro-connected' ), isConnecting );
    show( field( 'div-pi-status' ), current.hasStatus );
    show( field( 'div-colo-ref' ), isConnecting );
    setChoice( field( 'pi-status' ), port.switch_port?.physical_interface?.status ?? 0 );
    field( 'colo-ref' ).value      = port.colo_circuit_ref ?? '';
    field( 'public-notes' ).value  = port.notes ?? '';
    field( 'private-notes' ).value = port.private_notes ?? '';

    stopHeadings.forEach( stop => stop() );
    stopHeadings = [ 'public-notes', 'private-notes' ].map( name => offerHeading( field( name ), heading ) );

    if( link.dataset.notesTarget ) {
        Tab.getOrCreateInstance( one( `#notes-modal a[href="${link.dataset.notesTarget}"]` ) ).show();
    }
    showModal( one( '#notes-modal' ) );
} );

on( 'click', '#notes-modal-btn-confirm', async() => {
    const { port, action, url, hasStatus } = current;
    const reference = field( 'colo-ref' ).value;

    confirmButton().disabled = true;
    if( action === 'set-connected' && reference === '' && !await ask( 'Colocation Reference', 'You have not entered a colocation reference. You may proceed without it by clicking continue '
        + 'below. If you do, please return and enter the co-location reference later.', { accept: 'Continue' } ) ) {
        confirmButton().disabled = false;
        return;
    }

    try {
        await request( `${notesUrl}/${port.id}`, { method: 'POST', data: {
            pppId:            port.id,
            notes:            field( 'public-notes' ).value,
            private_notes:    field( 'private-notes' ).value,
            pi_status:        hasStatus ? field( 'pi-status' ).value : null,
            colo_circuit_ref: action === 'set-connected' ? reference : null,
        } } );
        action === 'edit-notes' ? window.location.href = url : submitForm( url );
    } catch( error ) {
        failed( 'Could not update notes. API / AJAX / network error', error );
    }
    closeModal( one( '#notes-modal' ) );
    confirmButton().disabled = false;
} );

// --- files

const icon = ( id, name, title ) => make( 'i', { id, class: `fa ${name} fa-lg cursor-pointer`, role: 'button', title } );

on( 'click', '.btn-upload-file', async( event, { href } ) => {
    event.preventDefault();

    await uploadFiles( {
        title: 'Files Upload (Files will be private by default)',
        url: href,
        maxSize,
        actions: ( { id, isPrivate: startsPrivate }, item ) => {
            const privacy = icon( `uploaded-file-toggle-private-${id}`, startsPrivate ? 'fa-lock' : 'fa-unlock', 'Public or private' );
            const remove  = icon( `uploaded-file-delete-${id}`, 'fa-trash', 'Delete' );

            item.id = `uploaded-file-${id}`;
            privacy.addEventListener( 'click', async() => {
                try {
                    const { isPrivate } = await request( `${fileUrl}/toggle-privacy/${id}`, { method: 'POST' } );
                    privacy.classList.toggle( 'fa-lock', isPrivate );
                    privacy.classList.toggle( 'fa-unlock', !isPrivate );
                } catch( error ) {
                    failed( 'The file could not be changed. Please try again.', error );
                }
            } );
            remove.addEventListener( 'click', async() => {
                try {
                    const { success, message } = await request( `${fileUrl}/delete/${id}`, { method: 'DELETE', data: { jsonResponse: 1 } } );
                    success ? item.remove() : failed( message );
                } catch( error ) {
                    failed( 'The file could not be deleted. Please try again.', error );
                }
            } );

            return [ privacy, remove ];
        },
    } );
    window.location.reload();
} );

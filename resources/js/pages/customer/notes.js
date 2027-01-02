/**
 * The notes about a customer, on their overview and on their own dashboard.
 */
import { Modal } from 'bootstrap';
import { tell } from '../../dialogs.js';
import { on, one, pageData, show } from '../../dom.js';
import { failed, request } from '../../requests.js';

const { isOpen, notesUrl, pingUrl, createUrl, getUrl } = pageData( 'customer/notes' );

const modal   = id => Modal.getOrCreateInstance( one( id ) );
const title   = () => one( '#co-notes-ftitle' );
const warning = () => show( one( '#co-notes-warning' ), one( '#co-notes-fpublic' ).checked );
let save = {}; // where the note in the dialog is sent to

// --- everyone: read notes

on( 'click', '.btn-view-note', async( event, { href } ) => {
    event.preventDefault();
    try {
        const { note } = await request( href );
        one( '#co-notes-view-dialog-title' ).textContent = note.title;
        one( '#co-notes-view-dialog-note' ).innerHTML    = note.note_parsedown; // (the server removes anything that is not safe)
        one( '#co-notes-view-dialog-date' ).textContent  = `Note first created: ${note.created_at}`;
        modal( '#co-notes-view-dialog' ).show();
    } catch( error ) {
        failed( 'The note could not be loaded.', error );
    }
} );

function markAsRead() {
    one( '#notes-unread-indicator' )?.remove();
    request( pingUrl ).catch( console.error );
}
if( isOpen ) {
    markAsRead();
}
one( '#tab-notes' )?.addEventListener( 'shown.bs.tab', markAsRead );

// --- administrators: write them

function openNote( { id, title: text = '', note = '', created_at: created, private: isPrivate = true }, url ) {
    save = { url, method: id ? 'PUT' : 'POST' };
    one( '#co-notes-dialog-title-action' ).textContent = id ? 'Edit' : 'Create a';
    one( '#co-notes-fadd' ).textContent                = id ? 'Save' : 'Create';
    one( '#co-notes-dialog-date' ).textContent         = id ? `Note first created: ${created}` : '';
    title().value                       = text;
    one( '#co-notes-fnote' ).value      = note;
    one( '#co-notes-fpublic' ).checked  = !isPrivate;
    one( '#co-notes-fpreview' ).replaceChildren();
    warning();
    modal( '#co-notes-dialog' ).show();
}

on( 'click', '.btn-create-note, #co-notes-add-link', event => {
    event.preventDefault();
    openNote( {}, createUrl );
} );

on( 'click', '.btn-edit-note', async( event, { href, dataset } ) => {
    event.preventDefault();
    try {
        openNote( ( await request( `${getUrl}/${dataset.objectId}` ) ).note, href );
    } catch( error ) {
        failed( 'The note could not be loaded.', error );
    }
} );

on( 'change', '#co-notes-fpublic', warning );
one( '#co-notes-dialog' )?.addEventListener( 'shown.bs.modal', () => title().focus() );

async function saveNote( event ) {
    event.preventDefault();

    for( const [ name, field ] of [ [ 'title', title() ], [ 'body', one( '#co-notes-fnote' ) ] ] ) {
        if( field.value === '' ) {
            await tell( 'Error', `Error! A ${name} for the note is required.` );
            field.focus();
            return;
        }
    }

    const button = one( '#co-notes-fadd' );
    button.disabled = true;
    try {
        await request( save.url, { method: save.method, data: new URLSearchParams( new FormData( one( '#co-notes-form' ) ) ) } );
        window.location.href = notesUrl;
    } catch( error ) {
        button.disabled = false;
        failed( `Error! Could not save your note. ${error.errors ? error.body.message : ''}`, error );
    }
}
on( 'click', '#co-notes-fadd', saveNote );
on( 'submit', '#co-notes-form', saveNote );

// be told of changes, or not
on( 'click', '.btn-watch', async( event, button ) => {
    event.preventDefault();
    try {
        button.textContent = await request( button.href, { method: 'POST' } ) || button.textContent;
    } catch( error ) {
        failed( 'This could not be changed. Please try again.', error );
    }
} );

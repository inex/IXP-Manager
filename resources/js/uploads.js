/**
 * Uploading files, by choosing them or by dropping them: in a form, and in a dialog.
 */
import { all, make, one } from './dom.js';
import { openDialog } from './dialogs.js';
import { token } from './requests.js';

const size = bytes => bytes >= 1048576 ? `${( bytes / 1048576 ).toFixed( 2 )} MB` : `${( bytes / 1024 ).toFixed( 2 )} KB`;

/**
 * Send one file. (This is not with fetch(), which cannot tell how much has been sent.)
 *
 * @returns {Promise<Object>} the answer of the server
 */
function send( url, file, onProgress ) {
    return new Promise( ( resolve, reject ) => {
        const request = new XMLHttpRequest();
        const data    = new FormData();
        data.append( 'file', file );

        request.upload.addEventListener( 'progress', ( { loaded, total } ) => onProgress( loaded / total * 100 ) );
        request.addEventListener( 'error', () => reject( new Error( 'Unable to reach the server.' ) ) );
        request.addEventListener( 'load', () => {
            if( request.status >= 200 && request.status < 300 && request.response ) {
                resolve( request.response );
            } else {
                reject( new Error( `Server Error (${request.status}): ${request.statusText || 'Unknown error occurred.'}` ) );
            }
        } );

        request.open( 'POST', url );
        request.responseType = 'json';
        request.setRequestHeader( 'X-CSRF-TOKEN', token() );
        request.setRequestHeader( 'X-Requested-With', 'XMLHttpRequest' );
        request.setRequestHeader( 'Accept', 'application/json' );
        request.send( data );
    } );
}

/**
 * @param {{ title: string, url: string, maxSize: string, actions: function( Object, Element ): Array<Element> }} options
 *     actions() gives the buttons for a file that was uploaded, from the answer of the server and the element of that file
 *
 * @returns {Promise<void>} when the dialog has been closed
 */
export async function uploadFiles( { title, url, maxSize, actions } ) {
    const input = make( 'input', { type: 'file', class: 'd-none', name: 'file', multiple: '' } );
    const drop  = make( 'div', { id: 'drop', class: 'droppable fw-bold' },
        'Drop Files Here \u00a0',
        make( 'button', { type: 'button', class: 'btn btn-success', id: 'upload-drop-a' }, make( 'i', { class: 'fa fa-upload' } ), ' Browse' ),
        make( 'div', { class: 'small mt-2' }, `(max size ${maxSize})` ),
        input );
    const list  = make( 'ul', { id: 'upload-ul', class: 'list-unstyled mb-0' } );

    async function add( file ) {
        const bar      = make( 'div', { class: 'progress-bar' } );
        const progress = make( 'div', { class: 'progress', role: 'progressbar', 'aria-label': 'Upload' }, bar );
        const message  = make( 'span', {} );
        const text     = make( 'div', { class: 'me-auto text-break' }, make( 'div', { class: 'fw-bold' }, file.name ), make( 'div', { class: 'text-secondary' }, size( file.size ) ), message );
        const buttons  = make( 'div', { class: 'd-flex gap-2 align-items-center' } );
        const item     = make( 'li', { class: 'border-top p-2' }, make( 'div', { class: 'd-flex gap-3' }, text, buttons ), progress );
        list.append( item );

        const finish = ( isGood, content ) => {
            progress.remove();
            message.className   = isGood ? 'text-success' : 'text-danger';
            message.textContent = content;
            buttons.append( make( 'i', { class: isGood ? 'fa fa-check text-success' : 'fa fa-times text-danger' } ) );
        };

        try {
            const answer = await send( url, file, percent => bar.style.width = `${percent}%` );
            finish( answer.success, answer.success ? answer.message : `Upload Error: ${answer.message}` );
            if( answer.success ) {
                buttons.append( ...actions( answer, item ) );
            }
        } catch( error ) {
            finish( false, `Upload Error: ${error.message}` );
        }
    }

    one( 'button', drop ).addEventListener( 'click', () => input.click() );
    input.addEventListener( 'change', () => {
        [ ...input.files ].forEach( add );
        input.value = ''; // so that the same file can be chosen again
    } );

    // a file that is dropped beside it must not replace the page
    const closed = new AbortController();
    [ 'dragover', 'drop' ].forEach( type => document.addEventListener( type, event => event.preventDefault(), { signal: closed.signal } ) );
    drop.addEventListener( 'dragover', () => drop.classList.add( 'hover' ) );
    [ 'dragleave', 'drop' ].forEach( type => drop.addEventListener( type, () => drop.classList.remove( 'hover' ) ) );
    drop.addEventListener( 'drop', event => [ ...event.dataTransfer.files ].forEach( add ) );

    await openDialog( { title, body: make( 'div', { id: 'upload' }, drop, list ), size: 'lg' } ).answer;
    closed.abort();
}

/**
 * Show the file fields of forms as an area to drop a file on, with a button to choose one. The field itself is still there,
 * and is sent with its form as usual. Add data-ixp-drop to the field, with the largest size as its value, if there is one:
 *
 *     Former::file( 'logo' )->dataIxpDrop( ViewHelper::maxFileUploadSize() )
 */
export function setUpFileFields( container = document ) {
    all( 'input[type="file"][data-ixp-drop]', container ).filter( input => !input.closest( '.droppable' ) ).forEach( input => {
        const browse = make( 'button', { type: 'button', class: 'btn btn-white btn-sm ms-2' }, make( 'i', { class: 'fa fa-upload' } ), ' Browse' );
        const chosen = make( 'div', { class: 'ixp-chosen-file fw-bold text-body text-break mb-2 d-none', role: 'status' } );
        const limit  = input.dataset.ixpDrop ? [ make( 'div', { class: 'small mt-2' }, `(max size ${input.dataset.ixpDrop})` ) ] : [];
        const area   = make( 'div', { class: 'droppable mt-0' }, chosen, make( 'div', {}, 'Drop a file here, or', browse ), ...limit );

        const showChosen = () => {
            chosen.textContent = [ ...input.files ].map( file => `${file.name} (${size( file.size )})` ).join( ', ' );
            chosen.classList.toggle( 'd-none', input.files.length === 0 );
            if( input.files.length > 0 ) {
                area.classList.remove( 'is-invalid' );
            }
        };

        area.classList.toggle( 'is-invalid', input.classList.contains( 'is-invalid' ) ); // (shows the message after it)
        input.replaceWith( area );
        area.append( input );
        input.className = 'visually-hidden';
        input.tabIndex  = -1;     // (the button is there for the keyboard)
        showChosen();             // the browser may have kept it, after going back

        browse.addEventListener( 'click', () => input.click() );
        input.addEventListener( 'change', showChosen );

        area.addEventListener( 'dragover', () => area.classList.add( 'hover' ) );
        [ 'dragleave', 'drop' ].forEach( type => area.addEventListener( type, () => area.classList.remove( 'hover' ) ) );
        area.addEventListener( 'drop', event => {
            const files = new DataTransfer();
            [ ...event.dataTransfer.files ].slice( 0, input.multiple ? undefined : 1 ).forEach( file => files.items.add( file ) );
            if( files.files.length > 0 ) {
                input.files = files.files;
                input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
            }
        } );

        // a file that is dropped beside it must not replace the page, and what was entered
        [ 'dragover', 'drop' ].forEach( type => document.addEventListener( type, event => event.preventDefault() ) );
    } );
}

setUpFileFields();

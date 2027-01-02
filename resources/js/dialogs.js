/**
 * Dialogs that are not part of a page: to tell, to ask, and to show something.
 *
 * Text is shown as text. To show anything else, give an element (see make() in dom.js).
 */
import { Modal } from 'bootstrap';
import { make } from './dom.js';

/**
 * @param {{
 *     title: string,
 *     body: string|Node|Array<string|Node>,
 *     buttons?: Array<{ label: string, value?: *, style?: string, id?: string, type?: 'accept'|'cancel' }>,
 *     size?: 'sm'|'lg'|'xl',
 * }} options what closes the dialog is the value of the button, or null if it was closed in another way
 *
 * @returns {{ element: Element, body: Element, chosen: Promise<*>, answer: Promise<*>, close: function }} the same answer
 *     twice: at once, and when the dialog has closed, such as to open another
 */
export function openDialog( { title, body, buttons = [ { label: 'Close', value: null, type: 'cancel' } ], size } ) {
    const content = make( 'div', { class: 'modal-body text-break' }, ...[ body ].flat() );
    const footer  = make( 'div', { class: 'modal-footer' } );
    const id      = `ixp-dialog-${Date.now()}`;
    const cross   = make( 'button', { type: 'button', class: 'btn-close', 'aria-label': 'Close' } );
    const element = make( 'div', { class: 'modal fade ixp-dialog', tabindex: '-1', 'aria-labelledby': id },
        make( 'div', { class: `modal-dialog modal-dialog-scrollable ${size ? `modal-${size}` : ''}` },
            make( 'div', { class: 'modal-content' },
                make( 'div', { class: 'modal-header' },
                    make( 'h5', { class: 'modal-title', id }, title ),
                    cross ),
                content,
                footer ) ) );

    let result = null, choose;
    const chosen = new Promise( resolve => choose = resolve );
    const close  = value => {
        choose( result = value ?? null );

        closeModal( element );
    };
    cross.addEventListener( 'click', () => close( null ) );

    buttons.forEach( ( { label, value = null, style = 'secondary', id: buttonId, type } ) => {
        const button = make( 'button', { type: 'button', class: `btn btn-${style} ${type ? `ixp-dialog-${type}` : ''}`, ...( buttonId ? { id: buttonId } : {} ) }, label );
        button.addEventListener( 'click', () => close( value ) );
        footer.append( button );
    } );

    document.body.append( element );
    const modal = new Modal( element );

    element.addEventListener( 'hide.bs.modal', () => choose( result ) );
    const answer = new Promise( resolve => element.addEventListener( 'hidden.bs.modal', () => {
        modal.dispose();
        element.remove();

        // Bootstrap expects one dialog at a time: if this was opened from another, the page must still not scroll
        if( document.querySelector( '.modal.show' ) ) {
            document.body.classList.add( 'modal-open' );
            document.body.style.overflow = 'hidden';
        }
        resolve( result );
    } ) );

    element.addEventListener( 'shown.bs.modal', () => ( element.querySelector( '[autofocus]' ) ?? element.querySelector( '.ixp-dialog-accept' ) )?.focus() );
    showModal( element );

    return { element, body: content, chosen, answer, close };
}

// Bootstrap does not close a dialog that is still opening, such as when the answer to a request is quick
const opening = new WeakMap();

/** Open a dialog that is part of the page */
export function showModal( element ) {
    if( !element.classList.contains( 'show' ) ) {
        opening.set( element, new Promise( resolve => element.addEventListener( 'shown.bs.modal', resolve, { once: true } ) ) );
        Modal.getOrCreateInstance( element ).show();
    }
}

/** ... and close it */
export async function closeModal( element ) {
    await opening.get( element );
    Modal.getInstance( element )?.hide();
}

/** Show a message, until it is closed */
export const tell = ( title, message ) => openDialog( { title, body: message, buttons: [ { label: 'OK', style: 'primary', type: 'accept' } ] } ).answer;

/**
 * Ask a question: true if it is accepted
 */
export async function ask( title, message, { accept = 'OK', cancel = 'Cancel', style = 'primary' } = {} ) {
    return await openDialog( {
        title,
        body: message,
        buttons: [ { label: cancel, type: 'cancel' }, { label: accept, value: true, style, type: 'accept' } ],
    } ).answer === true;
}

/**
 * Ask for a text: null if it is cancelled
 */
export async function askFor( title, { accept = 'OK', cancel = 'Cancel' } = {} ) {
    const input  = make( 'input', { type: 'text', class: 'form-control ixp-dialog-input', autocomplete: 'off', autofocus: '', 'aria-label': title } );
    const dialog = openDialog( {
        title,
        body: input,
        buttons: [ { label: cancel, type: 'cancel' }, { label: accept, value: true, style: 'primary', type: 'accept' } ],
    } );
    input.addEventListener( 'keydown', event => {
        if( event.key === 'Enter' ) {
            event.preventDefault();
            dialog.close( true );
        }
    } );

    return await dialog.answer === true ? input.value : null;
}

/** What to show while waiting */
export const spinner = () => make( 'p', { class: 'text-center my-4' }, make( 'i', { class: 'fa fa-spinner fa-spin fa-2x' } ) );

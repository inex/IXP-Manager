/**
 * Links and buttons that change something, without a script of their own.
 *
 * With a question first:
 *
 *     <a href="{{ route( ... ) }}" data-ixp-confirm="Do you really want to delete this rack?" data-ixp-title="Delete Rack">
 *
 * and if it is accepted, the link is sent as a form with the method DELETE. These change that:
 *
 *     data-ixp-method="post"                the method
 *     data-ixp-button="Pause"               the button that accepts, in place of "Delete"
 *     data-ixp-style="primary"              its style, in place of "danger"
 *     data-ixp-detail="..."                 more to say, in bold
 *     data-ixp-fields='{ "active": 1 }'     more to send
 *     data-ixp-form="#form-commit"          send this form of the page, and not the link
 *     data-ixp-background                   send it in the background, and then load the page again, or go to the page in the value
 *     data-ixp-other='{ "label": "...", "style": "warning", "fields": { ... } }'
 *                                           another button, that sends more fields, or opens a page if it has "href"
 *
 * Without a question: <a href="..." data-ixp-submit> sends the link as a form, with the method POST or data-ixp-method.
 */
import { make, on, one } from './dom.js';
import { openDialog } from './dialogs.js';
import { failed, request, submitForm } from './requests.js';

const disabled = element => element.matches( '.disabled, :disabled' );
const json     = text => text ? JSON.parse( text ) : {};

async function confirm( element ) {
    const { ixpConfirm: question, ixpTitle: title = element.title, ixpDetail: detail, ixpButton: button = 'Delete', ixpStyle: style = 'danger', ...options } = element.dataset;
    const other = json( options.ixpOther );

    const answer = await openDialog( {
        title,
        body: [ make( 'p', { class: 'mb-0' }, question ), ...( detail ? [ make( 'p', { class: 'mt-3 mb-0 fw-bold' }, detail ) ] : [] ) ],
        buttons: [
            { label: 'Close', type: 'cancel' },
            ...( other.label ? [ { label: other.label, value: 'other', style: other.style ?? 'warning' } ] : [] ),
            { label: button, value: 'accept', style, type: 'accept' },
        ],
    } ).chosen;

    if( answer === null ) {
        return;
    }

    if( answer === 'other' && other.href ) {
        window.location.href = other.href;
        return;
    }

    if( options.ixpForm ) {
        one( options.ixpForm ).submit();
        return;
    }

    const method = options.ixpMethod ?? 'delete';
    const fields = { ...json( options.ixpFields ), ...( answer === 'other' ? other.fields : {} ) };

    if( options.ixpBackground === undefined ) {
        submitForm( element.href, method, fields );
        return;
    }

    try {
        await request( element.href, { method: method.toUpperCase(), data: fields } );
        options.ixpBackground ? window.location.assign( options.ixpBackground ) : window.location.reload();
    } catch( error ) {
        failed( 'This could not be done. Please try again.', error );
    }
}

on( 'click', '[data-ixp-confirm]', ( event, element ) => {
    event.preventDefault();
    if( !disabled( element ) ) {
        confirm( element );
    }
} );

on( 'click', '[data-ixp-submit]', ( event, element ) => {
    event.preventDefault();
    if( !disabled( element ) ) {
        submitForm( element.href, element.dataset.ixpMethod ?? 'post', json( element.dataset.ixpFields ) );
    }
} );

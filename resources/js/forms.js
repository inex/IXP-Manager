/**
 * What the forms of many pages have in common.
 */
import { Tab } from 'bootstrap';
import { all, make, on, one, pageData, show } from './dom.js';
import { request } from './requests.js';

// The Help button shows and hides the help of each field, and the instructions above the form
on( 'click', '#help-btn', () => {
    all( '.former-help-text' ).forEach( help => help.classList.toggle( 'ixp-show-help' ) );
    one( '#instructions-alert' )?.classList.toggle( 'show' );
} );

// Notes are written in Markdown, and have a tab with a preview
on( 'click', '.tab-link-body-note', ( event, link ) => {
    event.preventDefault();
    Tab.getOrCreateInstance( link ).show();
} );

on( 'click', '.tab-link-preview-note', async( event, link ) => {
    event.preventDefault();
    Tab.getOrCreateInstance( link ).show();

    const card    = link.closest( '.card' );
    const preview = one( '.well-preview', card );
    try {
        const { html } = await request( pageData( 'layout' ).markdownUrl, { method: 'POST', data: { text: one( 'textarea', card ).value } } );
        preview.innerHTML = html; // (the server removes anything that is not safe)
    } catch( error ) {
        console.error( error );
        preview.textContent = 'Error!';
    }
} );

/*
 * Choosing an option goes to another page: <select id="vlan" data-ixp-go="/vlans/{vlan}">. This can also be on what is around
 * several of them. Each {id} is replaced with what is chosen there.
 */
on( 'change', '[data-ixp-go]', ( event, element ) => {
    if( event.target.value !== '' ) {
        window.location.href = element.dataset.ixpGo.replace( /\{([\w-]+)\}/g, ( match, id ) => encodeURIComponent( one( `#${id}` ).value ) );
    }
} );

// Choosing an option sends the form that it is in: <select data-ixp-change-submits>
on( 'change', '[data-ixp-change-submits]', ( event, { form } ) => form.requestSubmit() );

/*
 * A checkbox can show or hide a part of the form: data-ixp-checked-shows="#extra", or data-ixp-checked-hides="#extra".
 */
function followCheckbox( checkbox ) {
    const { ixpCheckedShows: shows, ixpCheckedHides: hides } = checkbox.dataset;
    if( shows ) {
        show( one( shows ), checkbox.checked );
    }
    if( hides ) {
        show( one( hides ), !checkbox.checked );
    }
}
on( 'change', '[data-ixp-checked-shows], [data-ixp-checked-hides]', ( event, checkbox ) => followCheckbox( checkbox ) );
all( '[data-ixp-checked-shows], [data-ixp-checked-hides]' ).forEach( followCheckbox );

// Where to go to with Cancel can depend on the page that someone came from, and is kept if the form has mistakes
if( one( '#linkCancel' ) && one( '#btnCancel' ) ) {
    one( '#btnCancel' ).href = one( '#linkCancel' ).value;
}

// A button that fills in a field: <button data-ixp-fill="#date" data-ixp-value="2026-01-31">Today</button>
on( 'click', '[data-ixp-fill]', ( event, { dataset } ) => one( dataset.ixpFill ).value = dataset.ixpValue );

// What is entered here is also a good start for another field, if that is empty: data-ixp-copy-to="#shortname"
on( 'focusout', '[data-ixp-copy-to]', ( event, input ) => one( input.dataset.ixpCopyTo ).value ||= input.value );

/** Remove what showFeedback() showed */
export function clearFeedback( field ) {
    [ field, field.tomselect?.wrapper ].forEach( element => element?.classList.remove( 'is-valid', 'is-invalid' ) );
    all( '.feedback, .invalid-feedback', field.parentElement ).forEach( feedback => feedback.remove() );
}

/** Say below a field that it was accepted, or what is wrong with it */
export function showFeedback( field, valid, message ) {
    clearFeedback( field );
    [ field, field.tomselect?.wrapper ].forEach( element => element?.classList.add( valid ? 'is-valid' : 'is-invalid' ) );
    field.parentElement.append( make( 'div', { class: `feedback ${valid ? 'valid' : 'invalid'}-feedback d-block` }, message ) );
}

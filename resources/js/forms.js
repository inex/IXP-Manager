/**
 * What the forms of many pages have in common.
 */
import { Tab } from 'bootstrap';
import { all, on, one } from './dom.js';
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
        const { html } = await request( MARKDOWN_URL, { method: 'POST', data: { text: one( 'textarea', card ).value } } );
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

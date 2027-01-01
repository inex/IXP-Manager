/**
 * Links that look up an AS number or a prefix, and others that show an answer from the server in a dialog.
 *
 * ViewHelper::asNumber() and ViewHelper::whoisPrefix() make the first two.
 */
import { make, on } from './dom.js';
import { openDialog, spinner } from './dialogs.js';
import { failed, request } from './requests.js';

/**
 * Open a dialog, and fill it with what a request answers.
 *
 * @param {string} title
 * @param {string} url
 * @param {function( * ): Node} show makes an element from the answer
 * @param {string} notFound what to say if there is no answer
 */
export async function showAnswer( title, url, show, { size = 'lg', notFound = 'Nothing was found.' } = {} ) {
    const dialog = openDialog( { title, body: spinner(), size } );

    try {
        dialog.body.replaceChildren( show( await request( url ) ) );
    } catch( error ) {
        if( error.status !== 404 ) {
            console.error( error );
        }
        dialog.body.replaceChildren( error.status === 404 ? notFound : 'The request failed. Please try again.' );
    }
}

const asText = text => make( 'pre', { class: 'mb-0' }, typeof text === 'string' ? text : JSON.stringify( text, null, 2 ) );

on( 'click', '[data-ixp-asn]', ( event, element ) => {
    event.preventDefault();
    showAnswer( 'AS Number Lookup', `${WHOIS_ASN_URL}/${element.dataset.ixpAsn}`, asText, { notFound: 'No information found for the requested AS' } );
} );

on( 'click', '[data-ixp-prefix]', ( event, element ) => {
    event.preventDefault();
    const [ address, length ] = element.dataset.ixpPrefix.split( '/' );
    showAnswer( 'Prefix Whois Lookup', encodeURI( `${WHOIS_PREFIX_URL}/${address}/${length ?? ''}` ), asText );
} );

// the metadata of a file: a <template> has an element for each part, such as <span data-field="size">
on( 'click', '[data-ixp-metadata]', ( event, element ) => {
    event.preventDefault();
    showAnswer( 'File Metadata', element.href, data => {
        const content = document.querySelector( element.dataset.ixpMetadata ).content.cloneNode( true );
        content.querySelectorAll( '[data-field]' ).forEach( field => {
            field.textContent = data[ field.dataset.field ] ?? field.dataset.default ?? '';
        } );
        return content;
    }, { size: 'xl' } );
} );

// a list of rules, such as for passwords
on( 'click', '[data-policy]', ( event, element ) => {
    event.preventDefault();
    openDialog( { title: 'Password Policy', body: make( 'ul', { class: 'mb-0' }, ...JSON.parse( element.dataset.policy ).map( rule => make( 'li', {}, rule ) ) ) } );
} );

// a text that is too long for where its button is
on( 'click', '[data-ixp-show]', ( event, element ) => {
    event.preventDefault();
    openDialog( { title: element.dataset.ixpTitle ?? element.title, body: asText( element.dataset.ixpShow ), size: 'lg' } );
} );

// JSON in a list, which is long: <a class="json-view" data-type="DB" data-value="{...}"> or, if it is not "DB", the URL that has it
on( 'click', '.json-view', async( event, { dataset: { type, value } } ) => {
    event.preventDefault();
    try {
        const json = type === 'DB' ? value : ( await request( value ) ).response;
        let text   = json;
        try {
            text = JSON.stringify( JSON.parse( json ), null, 2 );
        } catch {
            // it is not JSON: show what it is
        }
        openDialog( { title: 'View Json', body: make( 'pre', {}, text ), size: 'lg' } );
    } catch( error ) {
        failed( 'This could not be loaded. Please try again.', error );
    }
} );

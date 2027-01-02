/**
 * Links that look up an AS number or a prefix, and others that show an answer from the server in a dialog.
 *
 * ViewHelper::asNumber() and ViewHelper::whoisPrefix() make the first two.
 */
import { make, on, pageData } from './dom.js';
import { openDialog, spinner } from './dialogs.js';
import { failed, request } from './requests.js';

/**
 * Open a dialog, and fill it with what a request answers.
 *
 * @param {string} title
 * @param {string} url
 * @param {function( * ): (Node|Array<Node|string>)} show makes an element, or several, from the answer
 * @param {string|function( * ): string} notFound what to say if there is no answer, or makes that from what the server says
 */
export async function showAnswer( title, url, show, { size = 'lg', notFound = 'Nothing was found.' } = {} ) {
    const dialog = openDialog( { title, body: spinner(), size } );

    try {
        dialog.body.replaceChildren( ...[ show( await request( url ) ) ].flat() );
    } catch( error ) {
        if( error.status !== 404 ) {
            console.error( error );
        }
        const nothing = typeof notFound === 'function' ? notFound( error.body ) : notFound;
        dialog.body.replaceChildren( error.status === 404 ? nothing : 'The request failed. Please try again.' );
    }
}

const asText = text => make( 'pre', { class: 'mb-0' }, typeof text === 'string' ? text : JSON.stringify( text, null, 2 ) );

/** A list with a label for each value, without those that are not known */
const asList = ( labels, values ) => make( 'dl', { class: 'row mb-0' }, ...Object.entries( labels ).filter( ( [ name ] ) => values[ name ] ).flatMap( ( [ name, label ] ) => [
    make( 'dt', { class: 'col-sm-4' }, label ),
    make( 'dd', { class: 'col-sm-8' }, values[ name ] ),
] ) );

const ASN_LABELS = { Number: 'AS number', Name: 'AS name', Class: 'Class', Country: 'Country' };

/**
 * Show what is known about an AS number: lines such as "Name    : Example".
 */
function asAsn( answer ) {
    const values = Object.fromEntries( [ ...String( answer ).matchAll( /^(\w+)[ :]*: (.*)$/gm ) ].map( ( [ , name, value ] ) => [ name, value.trim() ] ) );

    return values.Number ? asList( ASN_LABELS, values ) : asText( answer );
}

/** What bgp.tools, and others with the same format, call each column, in the order to show them */
const ROUTE_LABELS = { 'BGP Prefix': 'Announced as', AS: 'AS number', 'AS Name': 'AS name', CC: 'Country', Registry: 'Registry', Allocated: 'Allocated' };

/** What bgp.tools has in a column if it does not know */
const UNKNOWN = [ '', '<nil>', '0', 'Unknown', '0001-01-01', 'ERR_AS_NAME_NOT_FOUND' ];

/**
 * Show what is known about a prefix. The answer is a table in text, which is too wide to read:
 *
 *     AS      | IP               | BGP Prefix          | CC | Registry | Allocated  | AS Name
 *     64496   | 192.0.2.0        | 192.0.2.0/24        | IE | RIPE     | 2010-01-01 | Example
 *
 * That of any other whois server is shown as it is.
 */
function asRoutes( answer ) {
    // (the server escapes it for HTML)
    const decoder = make( 'textarea' );
    decoder.innerHTML = answer;

    const cells  = line => line.split( '|' ).map( cell => cell.trim() );
    const lines  = decoder.value.split( /\r?\n/ ).filter( line => line.trim() !== '' );
    const header = lines.findIndex( line => cells( line ).includes( 'BGP Prefix' ) && cells( line ).includes( 'AS' ) );
    if( header === -1 ) {
        return [ asText( decoder.value ) ];
    }

    const names  = cells( lines[ header ] );
    const routes = lines.slice( header + 1 )
        .map( line => Object.fromEntries( cells( line ).map( ( cell, i ) => [ names[ i ], UNKNOWN.includes( cell ) ? '' : cell ] ) ) )
        .filter( route => route.AS );

    return routes.length === 0 ? [ 'No route for this prefix was found.' ] : routes.map( route => asList( ROUTE_LABELS, route ) );
}

on( 'click', '[data-ixp-asn]', ( event, element ) => {
    event.preventDefault();
    showAnswer( `AS Number Lookup: AS${element.dataset.ixpAsn}`, `${pageData( 'layout' ).whoisAsnUrl}/${element.dataset.ixpAsn}`, asAsn, {
        size: '',
        notFound: answer => String( answer ).startsWith( 'The list of AS numbers is empty' ) ? answer : 'No information found for the requested AS',
    } );
} );

on( 'click', '[data-ixp-prefix]', ( event, element ) => {
    event.preventDefault();
    const [ address, length ] = element.dataset.ixpPrefix.split( '/' );
    showAnswer( `Prefix Whois Lookup: ${element.dataset.ixpPrefix}`, encodeURI( `${pageData( 'layout' ).whoisPrefixUrl}/${address}/${length ?? ''}` ), asRoutes, { size: '' } );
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

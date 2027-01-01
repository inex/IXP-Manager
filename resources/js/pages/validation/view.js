/**
 * Show the results of the system validation, as they come.
 */
import { Popover } from 'bootstrap';
import { all, make, notice, on, one, pageData, show } from '../../dom.js';
import { setUpTips } from '../../menus.js';
import { request } from '../../requests.js';

const { url } = pageData( 'validation/view' );
const container = one( '#validation-container' );
const software  = one( '#software-table-list' );

const BADGES = {
    debug:      'bg-secondary-subtle text-secondary-emphasis',
    info:       'text-bg-info',
    suggestion: 'bg-warning-subtle text-warning-emphasis',
    warning:    'text-bg-warning',
    error:      'text-bg-danger',
};

const fromTemplate = id => one( id ).content.cloneNode( true );

function tip( button, title, text ) {
    button.title = title;
    button.dataset.bsContent = text;
    show( button );
}

function link( element, url, text ) {
    if( url ) {
        element.href = url;
        if( text ) {
            element.textContent = text;
        }
        show( element );
    }
}

function moreInformation( { type, text, url } ) {
    switch( type ) {
        case 'text': return [ make( 'span', {}, text ), make( 'br' ) ];
        case 'url':  return [ make( 'a', { href: url, target: '_blank', rel: 'noopener noreferrer' }, text ), make( 'br' ) ];
        default:
            console.warn( `Unhandled additional info type (${type})` );
            return [];
    }
}

function resultElement( { severity, message, additional_info: more, docs_url: docs, call_to_action: action, settings_url: settings } ) {
    const element = fromTemplate( '#result-template' );
    const badge   = one( '.severity', element );

    one( '.validation-result', element ).dataset.severity = severity;
    one( '.validation-content', element ).textContent     = message;
    badge.textContent = severity;
    badge.classList.add( 'badge', ...( BADGES[ severity ] ?? BADGES.info ).split( ' ' ) );
    if( more.length ) {
        one( '.validation-extra-content', element ).append( ...more.flatMap( moreInformation ) );
        show( one( '.validation-extra-content-icon', element ) );
    }
    link( one( '.validation-docs-link', element ), docs );
    link( one( '.validation-call-to-action', element ), action?.url, action?.text );
    link( one( '.validation-settings-link', element ), settings );

    return element;
}

function validationElement( { name, description, results, is_failed: isFailed, is_timedout: isTimedOut, failure } ) {
    const element = fromTemplate( '#validation-template' );

    one( '.validation-title', element ).textContent = name;
    tip( one( '.validation-info-button', element ), name, description );
    if( isFailed ) {
        tip( one( '.validation-failure-button', element ), 'An exception occurred while running the validation',
            `Uncaught ${failure.exception} at ${failure.file}:${failure.line}: ${failure.message}` );
    }
    show( one( '.validation-timeout-button', element ), isTimedOut );
    one( '.validation-wrapper', element ).append( ...( results.length ? results.map( resultElement ) : [ fromTemplate( '#no-output-template' ) ] ) );

    return element;
}

function softwareElement( { name, version } ) {
    const element = fromTemplate( '#software-table-row-template' );
    one( '.software-name', element ).textContent    = name;
    one( '.software-version', element ).textContent = version;

    return element;
}

function filterResults() {
    const visible = new Set( all( '.severity-toggle:not(.severity-disabled)' ).map( ( { dataset } ) => dataset.severity ) );
    const known   = new Set( all( '.severity-toggle' ).map( ( { dataset } ) => dataset.severity ) );
    const isShown = ( { dataset: { severity } } ) => visible.has( severity ) || !known.has( severity );

    all( '.validation-result' ).forEach( result => show( result, isShown( result ) ) );

    // without those that have nothing left to show, unless they did not work
    all( '.validation-wrapper' ).forEach( wrapper => {
        const results = all( '.validation-result', wrapper );
        const problem = one( '.validation-failure-button:not(.d-none), .validation-timeout-button:not(.d-none)', wrapper );
        show( wrapper, results.length === 0 || problem !== null || results.some( isShown ) );
    } );
}

on( 'click', '.severity-toggle', ( event, button ) => {
    button.classList.toggle( 'severity-disabled' );
    filterResults();
} );

on( 'click', '.validation-header', ( event, header ) => {
    const more = one( '.validation-extra-content', header.parentElement );
    if( more.childElementCount ) {
        more.classList.toggle( 'd-none' );
        one( '.validation-extra-content-icon', header ).classList.toggle( 'fa-rotate-180' );
    }
} );

async function load() {
    try {
        const { validations, complete } = await request( url );
        const finished = validations.filter( validation => validation.is_complete || validation.is_timedout );

        all( '[data-bs-toggle="popover"]', container ).forEach( button => Popover.getInstance( button )?.dispose() );
        container.replaceChildren( ...finished.map( validationElement ) );
        software.replaceChildren( ...finished.flatMap( validation => validation.software.map( softwareElement ) ) );
        setUpTips( container );
        filterResults();

        if( complete ) {
            one( '.loading-results-indicator' ).remove();
        } else {
            setTimeout( load, 1000 );
        }
    } catch( error ) {
        console.error( error );
        container.replaceChildren( notice( 'danger', 'Failed to load jobs. Please try again.' ) );
    }
}
load();

/**
 * Requests in the background, and forms that are sent without being on the page. Both include the CSRF token.
 */
import { one, make } from './dom.js';
import { tell } from './dialogs.js';

export const token = () => one( 'meta[name="csrf-token"]' )?.content ?? '';

/** What a server answers if it refuses a request or fails */
export class RequestError extends Error {
    constructor( url, status, body ) {
        super( `Request to ${url} failed with status ${status}` );
        this.status = status;
        this.body   = body;
    }

    /** The mistakes in a form, keyed by the name of the field: { name: [ 'The name field is required.' ] } */
    get errors() {
        return this.status === 422 ? this.body?.errors ?? null : null;
    }
}

/**
 * { ids: [ 1, 2 ], name: 'x' } as ids[]=1&ids[]=2&name=x. As PHP has it, nothing is sent for null.
 */
function parameters( data ) {
    const result = new URLSearchParams();
    Object.entries( data ).forEach( ( [ name, value ] ) => {
        if( Array.isArray( value ) ) {
            value.forEach( item => result.append( `${name}[]`, item ) );
        } else {
            result.append( name, value ?? '' );
        }
    } );

    return result;
}

/**
 * @param {string} url
 * @param {{ method?: string, data?: Object|FormData|URLSearchParams, timeout?: number }} options the timeout is in seconds
 *
 * @returns {Promise<*>} the answer: an object if it is JSON, or its text
 * @throws {RequestError} if it was not successful
 */
export async function request( url, { method = 'GET', data = null, timeout = 60 } = {} ) {
    const options = {
        method,
        headers: { 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json, text/html, */*' },
        signal: AbortSignal.timeout( timeout * 1000 ),
    };

    if( data ) {
        const body = data instanceof FormData || data instanceof URLSearchParams ? data : parameters( data );
        if( method === 'GET' ) {
            url += ( url.includes( '?' ) ? '&' : '?' ) + new URLSearchParams( body );
        } else {
            options.body = body;
        }
    }

    const response = await fetch( url, options );
    const text     = await response.text();
    let answer     = text;
    if( response.headers.get( 'Content-Type' )?.includes( 'json' ) ) {
        answer = text === '' ? null : JSON.parse( text );
    }

    if( !response.ok ) {
        throw new RequestError( url, response.status, answer );
    }

    return answer;
}

/**
 * Say that a request did not work. The details go to the browser's console.
 */
export function failed( message, error ) {
    console.error( error );
    return tell( 'Error', message );
}

/**
 * Send a form that is not on the page, and go to the page that answers it.
 */
export function submitForm( url, method = 'POST', fields = {} ) {
    method = method.toUpperCase();
    const form = make( 'form', { method: 'POST', action: url, class: 'd-none' } );

    Object.entries( { ...fields, _token: token(), ...( method === 'POST' ? {} : { _method: method } ) } )
        .forEach( ( [ name, value ] ) => form.append( make( 'input', { type: 'hidden', name, value } ) ) );

    document.body.append( form );
    form.submit();
}

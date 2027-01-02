/**
 * Short names for what scripts do the most.
 */

/** The first element that matches, or null */
export const one = ( selector, container = document ) => container.querySelector( selector );

/** All elements that match, as an array */
export const all = ( selector, container = document ) => [ ...container.querySelectorAll( selector ) ];

/**
 * Do something when an event happens on any element that matches, including those that are added to the page later.
 *
 * @param {string} type e.g. click
 * @param {string} selector
 * @param {function( Event, Element )} handler is given the event and the element that matches
 */
export function on( type, selector, handler ) {
    document.addEventListener( type, event => {
        const element = event.target.closest?.( selector );
        if( element ) {
            handler( event, element );
        }
    } );
}

/** Show or hide an element, or do nothing if there is none */
export function show( element, visible = true ) {
    if( element ) {
        element.classList.remove( 'collapse' );
        element.classList.toggle( 'd-none', !visible );
    }
}

export const hide = element => show( element, false );

/**
 * Make an element: make( 'a', { href: url, class: 'btn' }, 'Text', anotherElement ). Text is never read as HTML.
 */
export function make( tag, attributes = {}, ...children ) {
    const element = document.createElement( tag );
    Object.entries( attributes ).forEach( ( [ name, value ] ) => element.setAttribute( name, value ) );
    element.append( ...children );

    return element;
}

/** A message in the page: the style is info, success, warning or danger */
export const notice = ( style, ...content ) => make( 'div', { class: `alert alert-${style} d-flex align-items-center mt-4`, role: 'alert' },
    make( 'i', { class: 'fa fa-exclamation-circle fa-2x me-3' } ), make( 'div', {}, ...content ) );

/**
 * What PHP gives to the script of a page: see layouts/page-script.blade.php.
 */
export const pageData = script => JSON.parse( one( `script[data-page="${script}"]` )?.textContent ?? '{}' );

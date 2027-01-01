/**
 * Start a note with a heading, such as the date and who writes it. It is above the text when the field has the focus, and goes
 * again if nothing was written.
 *
 * @returns {function} call this to stop
 */
export function offerHeading( textarea, heading ) {
    const stop    = new AbortController();
    const options = { signal: stop.signal };

    textarea.addEventListener( 'focus', () => {
        textarea.value = heading + textarea.value;
        textarea.setSelectionRange( heading.length, heading.length );
    }, options );
    textarea.addEventListener( 'focusout', () => textarea.value = textarea.value.slice( heading.length ), options );
    textarea.addEventListener( 'input', () => stop.abort(), options );

    return () => stop.abort();
}

/**
 * Add several ports to a switch: the form has a name and a type for each.
 */
import { tell } from '../../dialogs.js';
import { all, on, one, pageData, show } from '../../dom.js';
import { setUpDropdowns } from '../../dropdowns.js';
import { clearFeedback, showFeedback } from '../../forms.js';

const { wasSent, errors } = pageData( 'switch-port/add' );

/** "Ethernet%d" with the number of the port */
const portName = ( format, number ) => format.replace( /%([%sd])/g, ( match, type ) => type === '%' ? '%' : number );

function generate() {
    const count = Number.parseInt( one( '#numports' ).value );
    const first = Number.parseInt( one( '#numfirst' ).value );
    const body  = one( '#ports-area tbody' );

    show( one( '#ports-area' ), false );
    body.replaceChildren();
    if( !( count > 0 ) ) {
        tell( 'Error', 'Invalid number of ports!' );
        return;
    }
    if( !( first >= 0 ) ) {
        tell( 'Error', 'Invalid number for first port!' );
        return;
    }

    for( let i = 0; i < count; i++ ) {
        const row  = one( '#port-template' ).content.cloneNode( true );
        const name = one( '.port-name', row );
        const type = one( '.port-type', row );
        name.id    = name.name = one( '.port-name-label', row ).htmlFor = `portName${i}`;
        type.id    = type.name = one( '.port-type-label', row ).htmlFor = `portType${i}`;
        name.value = portName( one( '#prefix' ).value, first + i );
        type.value = one( '#type' ).value;
        body.append( row );
    }
    setUpDropdowns( body );
    show( one( '#ports-area' ) );
    show( one( '#submit-area' ) );
}

on( 'click', '#generate-btn', event => {
    event.preventDefault();
    generate();
} );

on( 'submit', '#form', event => {
    all( '.port-name, select.port-type' ).forEach( field => {
        clearFeedback( field );
        if( field.value === '' ) {
            showFeedback( field, false, `The ${field.matches( '.port-name' ) ? 'name' : 'type'} field is required.` );
            event.preventDefault();
        }
    } );
} );

// the form had mistakes
if( wasSent ) {
    generate();
    Object.entries( errors ).forEach( ( [ id, [ message ] ] ) => {
        const field = document.getElementById( id );
        if( field?.closest( '#ports-area' ) ) {
            showFeedback( field, false, message );
        }
    } );
}

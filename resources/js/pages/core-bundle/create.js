/**
 * Create a core bundle with its links. Each link is made from a template, and the switches are the same for all of them: with a
 * second link, the switches and the link before it can no longer be changed.
 */
import { all, notice, on, one, pageData, show } from '../../dom.js';
import { setChoice, setOptions, setUpDropdowns } from '../../dropdowns.js';
import { failed, request } from '../../requests.js';
import { isSubnet, nextSubnet } from '../../subnets.js';

const { switches, switchUrl, portTypes, types } = pageData( 'core-bundle/create' );
const SIDES = [ 'a', 'b' ];

const field        = id => document.getElementById( id );
const switchOf     = side => field( `switch-${side}` );
const portOf       = ( link, side ) => one( `select.sp-${side}`, link );
const hiddenPortOf = ( link, side ) => one( `.hidden-sp-${side}`, link ); // (the server needs it also if the other cannot be changed)
const links        = () => all( '#core-links-area .core-link-form' );
const isType       = ( ...names ) => names.some( name => String( types[ name ] ) === field( 'type' ).value );

const clearMessages = () => all( '.message' ).forEach( message => message.replaceChildren() );
function complain( area, text ) {
    area.append( notice( 'danger', text ) );
    area.scrollIntoView( { behavior: 'smooth', block: 'center' } );
}

// --- the ports of both switches

/** @param {boolean} chooseNext choose the port after that of the link before */
async function loadPorts( link, side, chooseNext = false ) {
    const select = portOf( link, side );
    if( switchOf( side ).value === '' ) {
        setOptions( select, [] );
        return;
    }

    setOptions( select, [ { value: '', text: 'Loading please wait' } ] );
    try {
        const others    = links().filter( other => other !== link ).map( other => portOf( other, side ).value ).filter( Boolean );
        const { ports } = await request( `${switchUrl}/${switchOf( side ).value}/ports`, { data: { types: portTypes, notAssignToPI: 1, piNull: 1, spIdsExcluded: others } } );
        setOptions( select, [ { value: '', text: 'Choose a switch port' }, ...Object.values( ports ).map( port => ( { value: port.id, text: `${port.name} (${port.type})` } ) ) ] );

        if( chooseNext ) {
            const before = portOf( link.previousElementSibling, side );
            const next   = before.options[ before.selectedIndex + 1 ]?.value;
            if( [ ...select.options ].some( ( { value } ) => value === next ) ) {
                setChoice( select, next );
                hiddenPortOf( link, side ).value = next;
            }
        }
    } catch( error ) {
        setOptions( select, [ { value: '', text: 'ERROR' } ] );
        failed( 'The ports of the switch could not be loaded. Please try again.', error );
    }
}

on( 'change', 'select.sp-dd', ( event, select ) => hiddenPortOf( select.closest( '.core-link-form' ), select.dataset.valueSide ).value = select.value );

on( 'change', 'select.switch-dd', ( event, select ) => {
    const side = select.dataset.value;
    const link = links().at( -1 );
    if( link ) {
        loadPorts( link, side );
    }

    // a link is between two switches
    const other  = switchOf( side === 'a' ? 'b' : 'a' );
    const chosen = other.value;
    setOptions( other, [ ...( chosen === '' ? [ { value: '', text: 'Choose a switch' } ] : [] ), ...switches.filter( ( { id } ) => String( id ) !== select.value )
        .map( ( { id, name } ) => ( { value: id, text: name } ) ) ], chosen );
} );

// --- links

/** With more than one link, only the last can be changed */
function lock( link, isLocked ) {
    SIDES.forEach( side => portOf( link, side ).disabled = isLocked );
    SIDES.forEach( side => switchOf( side ).disabled = links().length > 1 );
    const remove = one( '.delete-core-link', link );
    if( remove ) {
        remove.disabled = isLocked;
    }
}

function addLink( before = null ) {
    const link   = one( '#core-link-template' ).content.firstElementChild.cloneNode( true );
    const number = links().length + 1;

    if( !isType( 'ecmp' ) ) {
        one( '.type-ecmp-only', link ).remove();
    }
    if( !before ) {
        one( '.delete-core-link', link ).remove();
    } else {
        one( '.delete-core-link', link ).id = `delete-cl-${number}`;
    }
    one( '.title-new-cl', link ).textContent = `Link ${number}:`;
    one( '.message-new-cl', link ).id = `message-${number}`;
    all( '.cl-input', link ).forEach( input => {
        input.name = `cl-details[${number}][${input.dataset.value}]`;
        if( !input.matches( '.checkbox-cl-hidden' ) ) {
            input.id = `${input.dataset.value}-${number}`;
        }
    } );
    all( 'label[data-for]', link ).forEach( label => label.htmlFor = `${label.dataset.for}-${number}` );
    one( '.enabled-cl', link ).checked = field( 'enabled' ).checked;

    one( '#core-links-area' ).append( link );
    setUpDropdowns( link );
    SIDES.forEach( side => loadPorts( link, side, before !== null ) );

    if( before ) {
        lock( before, true );
        one( '.enabled-cl', link ).checked ||= one( '.enabled-cl', before ).checked;
        if( isType( 'ecmp' ) ) {
            one( '.bfd', link ).checked = one( '.bfd', before ).checked;
            const subnet = one( '.subnet', before ).value;
            one( '.subnet', link ).value = subnet === '' ? '' : nextSubnet( subnet );
        }
    }
}

on( 'click', '#add-new-core-link', () => {
    clearMessages();
    const last    = links().at( -1 );
    const message = one( '.message-new-cl', last );
    const subnet  = one( '.subnet', last )?.value ?? '';

    if( SIDES.some( side => switchOf( side ).value === '' ) ) {
        complain( field( 'message-cl' ), 'Please select Switches for Side A and B.' );
    } else if( SIDES.some( side => portOf( last, side ).value === '' ) ) {
        complain( message, 'Please select Switch Ports for Side A and B.' );
    } else if( subnet !== '' && !isSubnet( subnet ) ) {
        complain( message, `The subnet ${subnet} is not valid!` );
    } else {
        addLink( last );
    }
} );

on( 'click', '.delete-core-link', ( event, button ) => {
    event.preventDefault();
    const link   = button.closest( '.core-link-form' );
    const before = link.previousElementSibling;
    link.remove();
    lock( before, false );
} );

// --- the bundle

function followType() {
    const isLag = isType( 'l2lag', 'l3lag' );

    show( field( 'stp-div' ), isType( 'l2lag' ) );
    show( field( 'l3-lag-area' ), isType( 'l3lag' ) );
    field( 'ipv4_subnet' ).required = isType( 'l3lag' );
    all( '.lag-area' ).forEach( area => show( area, isLag ) );
    all( '.input-lx-lag' ).forEach( input => input.required = isLag );

    clearMessages();
    one( '#core-links-area' ).replaceChildren();
    SIDES.forEach( side => switchOf( side ).disabled = false );
    show( field( 'div-links' ), field( 'type' ).value !== '' );
    if( field( 'type' ).value !== '' ) {
        addLink();
    }
}
field( 'type' ).addEventListener( 'change', followType );
if( field( 'type' ).value !== '' ) {
    followType();
}

on( 'change', '#enabled', ( event, { checked } ) => all( '.enabled-cl' ).forEach( checkbox => checkbox.checked = checked ) );

// before the browser says what is missing
on( 'click', '#core-bundle-submit-btn', event => {
    clearMessages();
    const subnet     = field( 'ipv4_subnet' ).value;
    const incomplete = links().find( link => SIDES.some( side => portOf( link, side ).value === '' ) );

    if( isType( 'l3lag' ) && subnet !== '' && !isSubnet( subnet ) ) {
        event.preventDefault();
        complain( field( 'message-cb' ), `The subnet ${subnet} is not valid!` );
    } else if( incomplete ) {
        event.preventDefault();
        complain( one( '.message-new-cl', incomplete ), 'You need to select switch ports.' );
    } else if( field( 'speed' ).value === '' ) {
        event.preventDefault();
        complain( field( 'message-cl' ), 'You need to select a speed.' );
    }
} );

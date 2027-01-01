/**
 * The peering matrix: show who a cell is about, only one column, its size, and which kind of peering.
 */
import { all, on, one, show } from '../../dom.js';

const table = one( '#table-pm' );

// --- the row and the column that the mouse is over, which a click keeps

let isLocked     = false; // by a click on a cell
let isOneColumn  = false; // by a click on a heading

const toggle = ( selector, name, isOn ) => all( selector, table ).forEach( element => element.classList.toggle( name, isOn ) );

/** The customer in a row or column: its name, its number and its heading */
const toggleCustomer = ( asn, name, isOn ) => toggle( `#td-name-${asn}, #td-asn-${asn}, #th-as-${asn}`, name, isOn );

function toggleCell( cell, isOn ) {
    const [ , x, y ] = cell.id.match( /^td-(\d+)-(\d+)$/ );
    all( 'colgroup', table )[ cell.cellIndex ].classList.toggle( 'hover', isOn );
    toggle( `.col-yasn-${y}`, 'hover2', isOn );
    toggle( `#td-name-${x}, #td-asn-${x}`, 'highlight2', isOn );
    toggleCustomer( y, 'highlight', isOn );
}

[ [ 'mouseover', true ], [ 'mouseout', false ] ].forEach( ( [ type, isOn ] ) => {
    on( type, '#table-pm td.peering', ( event, cell ) => {
        if( !isOneColumn && !isLocked ) {
            toggleCell( cell, isOn );
        }
    } );
    on( type, '#table-pm th.th-as', ( event, { dataset } ) => {
        if( !isOneColumn && !isLocked ) {
            toggleCustomer( dataset.id, 'highlight', isOn );
        }
    } );
} );

on( 'click', '#table-pm td.peering', () => {
    if( isOneColumn ) {
        return;
    }
    if( isLocked ) {
        [ 'hover', 'hover2', 'highlight', 'highlight2' ].forEach( name => toggle( `.${name}`, name, false ) );
    }
    isLocked = !isLocked;
} );

on( 'click', '#table-pm th.th-as', ( event, { dataset: { id } } ) => {
    isOneColumn = !isOneColumn;
    all( '.th-as, td.peering', table ).forEach( cell => show( cell, !isOneColumn || cell.matches( `#th-as-${id}, .col-yasn-${id}` ) ) );
    toggleCustomer( id, 'highlight', !isOneColumn );
} );

// --- size: one of the classes zoom1 to zoom5

on( 'click', '.btn-zoom', ( event, { id } ) => {
    const now  = Number( one( '#tbody-pm' ).className.match( /zoom(\d)/ )[ 1 ] );
    const next = Math.min( 5, Math.max( 1, now + ( id === 'btn-zoom-out' ? -1 : 1 ) ) );
    all( `.zoom${now}` ).forEach( element => element.classList.replace( `zoom${now}`, `zoom${next}` ) );
} );

// --- kinds of peering

const FILTERS = {
    all: { text: 'All Peerings',          only: 'td.bilateral-rs, td.bilateral-only, td.rs-only' },
    bi:  { text: 'Bilateral Peerings',    only: 'td.bilateral-rs, td.bilateral-only' },
    rs:  { text: 'Route Server Peerings', only: 'td.bilateral-rs, td.rs-only' },
};

on( 'click', '[id^="peer-filter-"]', ( event, link ) => {
    event.preventDefault();
    const { text, only } = FILTERS[ link.id.replace( 'peer-filter-', '' ) ];

    all( FILTERS.all.only, table ).forEach( cell => {
        cell.classList.toggle( 'peered', cell.matches( only ) );
        cell.classList.toggle( 'not-peered', !cell.matches( only ) );
    } );
    one( '#peer-dd-text' ).textContent = text;
    all( '[id^="peer-filter-"]' ).forEach( other => other.classList.toggle( 'active', other === link ) );
} );

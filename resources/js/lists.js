/**
 * Lists: tables that can be sorted and searched, and that hide the columns that do not fit, using DataTables.
 *
 * Add data-ixp-list to a <table>, or data-ixp-list="plain" for one that only hides the columns that do not fit. Change its
 * settings with DataTables' own data attributes, on the table or on the heading of a column:
 *
 *     <table data-ixp-list data-order='[[ 1, "desc" ]]' data-page-length="100"> ... <th data-orderable="false">
 *
 * and with these, on the heading of a column:
 *
 *     data-type="ip-address"                    sort IP addresses and networks by their value
 *     data-ixp-unit="bps" data-ixp-decimals="1" show numbers as 1.5 Mbps and so on
 */
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';

window.DataTable = DataTable;

const PLAIN = { ordering: false, searching: false, paging: false, info: false, layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null } };

/**
 * A text that sorts as the address does: 192.0.2.9 before 192.0.2.10, and 2001:db8::9 before 2001:db8::10. If there are
 * several, the first one counts.
 */
function sortableAddress( value ) {
    const [ address, length = '' ] = String( value ).replace( /<[^>]*>/g, ' ' ).trim().split( /[\s,]+/ )[ 0 ].split( '/' );

    if( !address.includes( ':' ) ) {
        return address.split( '.' ).map( part => part.padStart( 3, '0' ) ).join( '' ) + length.padStart( 3, '0' );
    }

    const [ head, tail ] = address.split( '::' ).map( part => part ? part.split( ':' ) : [] );
    const zeros = tail ? Array( Math.max( 0, 8 - head.length - tail.length ) ).fill( '0' ) : [];

    return [ ...head, ...zeros, ...( tail ?? [] ) ].map( part => part.toLowerCase().padStart( 4, '0' ) ).join( '' ) + length.padStart( 3, '0' );
}

DataTable.ext.type.order[ 'ip-address-pre' ] = sortableAddress;

/**
 * 1500000 as 1.5 Mbps, for the unit bps
 */
function withUnit( number, unit, decimals ) {
    const prefixes = [ '', 'K', 'M', 'G', 'T' ];
    while( number >= 1000 && prefixes.length > 1 ) {
        number /= 1000;
        prefixes.shift();
    }

    return number.toLocaleString( 'en', { minimumFractionDigits: decimals, maximumFractionDigits: decimals } ) + '&nbsp;' + prefixes[ 0 ] + unit;
}

function columnsWithUnits( table ) {
    // the last row of the head has one heading for each column
    return [ ...( table.tHead?.rows[ table.tHead.rows.length - 1 ]?.cells ?? [] ) ]
        .map( ( th, index ) => ( { th, index } ) )
        .filter( ( { th } ) => th.dataset.ixpUnit )
        .map( ( { th, index } ) => ( {
            targets: index,
            render: ( data, type ) => type === 'display' ? withUnit( Number( data ), th.dataset.ixpUnit, Number( th.dataset.ixpDecimals ?? 0 ) ) : Number( data ),
        } ) );
}

// Links from other pages that open a list with a filter have reset=1, to only show what they say: then, lists forget what was
// searched for before. It is taken out of the address, as it is not for when the page is loaded again.
const address = new URL( location.href );
const reset   = address.searchParams.has( 'reset' );
if( reset ) {
    address.searchParams.delete( 'reset' );
    history.replaceState( history.state, '', address );
}

/**
 * Set up the lists in an element: call this after adding one to a page.
 */
export function setUpLists( container = document ) {
    container.querySelectorAll( 'table[data-ixp-list]' ).forEach( table => {
        if( DataTable.isDataTable( table ) ) {
            return;
        }

        table.classList.remove( 'collapse' ); // hidden until now, so that it does not change as the page loads

        new DataTable( table, {
            stateSave: true,
            stateDuration: 0, // for good
            stateLoadParams: ( settings, state ) => {
                if( reset ) {
                    state.start = 0;
                    delete state.search;
                    state.columns?.forEach( column => delete column.search );
                }
            },
            stateSaveParams: ( settings, state ) => {
                if( table.dataset.ixpForgetOrder !== undefined ) {
                    delete state.order;
                }
            },
            responsive: true,
            autoWidth: table.dataset.responsive !== 'false', // (needed to know which columns fit)
            pageLength: 20,
            lengthMenu: [ [ 20, 50, 100, 500, -1 ], [ 20, 50, 100, 500, 'All' ] ],
            pagingType: 'simple_numbers',
            language: { lengthMenu: 'Show _MENU_ entries', paginate: { previous: 'Previous', next: 'Next' } },
            columnDefs: [
                { responsivePriority: 1, targets: 0 },
                { responsivePriority: 2, targets: -1 },
                ...columnsWithUnits( table ),
            ],
            ...( table.dataset.ixpList === 'plain' ? PLAIN : {} ),
        } );
    } );
}

/**
 * Fit the lists that can be seen to their space: those in a tab could not be measured until it was opened.
 */
export function fitLists() {
    DataTable.tables( { visible: true, api: true } ).columns.adjust().responsive.recalc();
}

// Once the page's own scripts have run, as they attach themselves to rows that a list then takes off the page
document.addEventListener( 'DOMContentLoaded', () => setTimeout( () => {
    setUpLists();
    fitLists();
} ) );

document.addEventListener( 'shown.bs.tab', fitLists );

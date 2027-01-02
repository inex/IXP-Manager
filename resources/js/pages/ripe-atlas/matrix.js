/**
 * Show who a cell of the matrix is about.
 */
import { all, on } from '../../dom.js';

const toggle = ( selector, name, isOn ) => all( selector ).forEach( element => element.classList.toggle( name, isOn ) );

[ [ 'mouseover', true ], [ 'mouseout', false ] ].forEach( ( [ type, isOn ] ) => {
    on( type, '#table-am .td-hover', ( event, { dataset: { asnX: x, asnY: y } } ) => {
        toggle( `.cell-y-${y}, .cell-x-${x}`, 'highlight', isOn );
        toggle( `.td-x-${x}, .td-y-${y}`, 'highlight2', isOn );
    } );
    on( type, '#table-am .cell-hover', ( event, { dataset } ) => toggle( `.cell-hover-${dataset.custAsn}`, 'highlight', isOn ) );
} );

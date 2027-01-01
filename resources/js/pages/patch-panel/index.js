/**
 * The options to find patch panels: the racks to choose from are those of the facility that is chosen.
 */
import { on, one, pageData } from '../../dom.js';

const { racks } = pageData( 'patch-panel/index' );
const facility  = one( '#adv-search-select-locations' );
const rack      = one( '#adv-search-select-cabinets' );

on( 'click', '#btn-filter-options', event => {
    event.preventDefault();
    one( '#filter-row' ).classList.toggle( 'show' );
} );

facility.addEventListener( 'change', () => {
    const there = Object.values( racks ).filter( ( { locationid } ) => locationid === Number( facility.value ) );
    rack.replaceChildren( new Option( 'All Racks', 'all' ), ...there.map( ( { id, name } ) => new Option( name, id ) ) );
} );

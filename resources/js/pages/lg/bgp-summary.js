/**
 * Show the details of a BGP session as Bird does. Each is in the element #p_... with its name.
 */
import { Modal } from 'bootstrap';
import { on, one, pageData, show } from '../../dom.js';

const protocols = pageData( 'lg/bgp-summary' );

const set    = ( name, value ) => one( `#p_${name}` ).textContent = value ?? '';
const list   = value => Array.isArray( value ) && value.length ? value.join( ' ' ) : 'n/a';
const column = value => String( value ?? 0 ).padStart( 10 );

/** The columns of Bird that we have for each */
const CHANGES = {
    import_updates:   [ 'received', 'rejected', 'filtered', 'ignored', 'accepted' ],
    import_withdraws: [ 'received', 'rejected', 'ignored', 'accepted' ],
    export_updates:   [ 'received', 'rejected', 'filtered', 'accepted' ],
    export_withdraws: [ 'received', 'accepted' ],
};

on( 'click', 'a[id^="protocol_details"]', ( event, { dataset: { protocol: name } } ) => {
    event.preventDefault();
    const protocol = protocols[ name ];

    one( '#title_p_name' ).textContent = name;
    set( 'name', name );
    [ 'bird_protocol', 'table', 'state', 'state_changed', 'connection', 'description', 'preference', 'input_filter', 'output_filter', 'import_limit', 'limit_action',
        'bgp_state', 'neighbor_address', 'neighbor_as', 'neighbor_id', 'source_address', 'route_limit_at', 'hold_timer', 'keepalive' ].forEach( key => set( key, protocol[ key ] ) );
    set( 'import_limit2', protocol.import_limit );
    show( one( '#p_o_import_limit' ), !!protocol.import_limit );
    show( one( '#p_o_route_limit_at' ), !!protocol.import_limit );

    [ 'imported', 'exported', 'preferred' ].forEach( key => set( `routes_${key}`, protocol.routes?.[ key ] ?? 0 ) );
    Object.entries( CHANGES ).forEach( ( [ change, keys ] ) => keys.forEach( key => set( `${change}_${key}`, column( protocol.route_changes?.[ change ]?.[ key ] ) ) ) );

    set( 'neighbor_capabilities', list( protocol.neighbor_capabilities ) );
    set( 'bgp_session', list( protocol.bgp_session ) );

    Modal.getOrCreateInstance( one( '#protocol-info-modal' ) ).show();
} );

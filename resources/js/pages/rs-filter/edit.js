/**
 * Add or change a route server filter: the peers to choose from depend on the LAN and the protocol, and the prefixes on the
 * customer and the protocol.
 */
import { make, on, one, pageData } from '../../dom.js';
import { setOptions, setUpDropdowns } from '../../dropdowns.js';
import { failed, request } from '../../requests.js';

const { customer, prefixes, peersUrl, prefixesUrl } = pageData( 'rs-filter/edit' );
const peer     = one( '#peer_id' );
const vlan     = one( '#vlan_id' );
const protocol = one( '#protocol' );

let chosenPeer = peer.value;

// if something is changed again before an answer comes, only the last answer counts
const latest = { peers: 0, advertised: 0, received: 0 };

function prefixInput( kind, value, disabled = false ) {
    const name  = `${kind}_prefix`;
    const input = make( 'input', { type: 'text', class: 'form-control', id: name, name, value } );
    input.disabled = disabled;
    one( `#area_${name}` ).replaceChildren( input );
}

function prefixDropdown( kind, available ) {
    const name   = `${kind}_prefix`;
    const chosen = prefixes[ kind ];
    const select = make( 'select', { class: 'chzn-select form-select', id: name, name } );

    setOptions( select, [ '*', ...available, ...( chosen === '*' || available.includes( chosen ) ? [] : [ chosen ] ) ].map( prefix => ( { value: prefix, text: prefix } ) ), chosen );
    one( `#area_${name}` ).replaceChildren( select );
    setUpDropdowns( one( `#area_${name}` ) );
}

/** @param {?string} id the customer whose prefixes these are, or null if it is not one customer */
async function loadPrefixes( kind, id ) {
    const attempt = ++latest[ kind ];
    if( id === null || protocol.value === '' ) {
        prefixInput( kind, '*', protocol.value === '' || ( kind === 'received' && peer.value === '0' ) );
        return;
    }

    try {
        const { prefixes: found } = await request( prefixesUrl, { method: 'POST', data: { custid: id, protocol: protocol.value } } );
        if( attempt === latest[ kind ] ) {
            // (there are none if the customer has too many to choose from)
            found && found.length ? prefixDropdown( kind, found.map( ( { prefix } ) => prefix ) ) : prefixInput( kind, prefixes[ kind ] );
        }
    } catch( error ) {
        failed( 'The prefixes could not be loaded. Please try again.', error );
    }
}

const loadAdvertised = () => loadPrefixes( 'advertised', customer );
const loadReceived   = () => loadPrefixes( 'received', [ '', '0' ].includes( peer.value ) ? null : peer.value );

async function loadPeers() {
    const attempt = ++latest.peers;
    setOptions( peer, [ { value: '', text: 'Loading please wait' } ] );

    try {
        const { listCustomers } = await request( peersUrl, { method: 'POST', data: { vlanid: vlan.value, protocol: protocol.value } } );
        if( attempt !== latest.peers ) {
            return;
        }
        const peers = Object.values( listCustomers ).map( ( { id, name } ) => ( { value: String( id ), text: name } ) );
        if( chosenPeer !== '0' && !peers.some( ( { value } ) => value === chosenPeer ) ) {
            chosenPeer = '';
            prefixes.received = '*';
        }
        setOptions( peer, [ { value: '', text: 'Choose a Peer' }, { value: '0', text: 'All Peers' }, ...peers ], chosenPeer );
    } catch( error ) {
        setOptions( peer, [ { value: '', text: 'ERROR' } ] );
        failed( 'The peers could not be loaded. Please try again.', error );
    }
    loadReceived();
}

vlan.addEventListener( 'change', loadPeers );

peer.addEventListener( 'change', () => {
    chosenPeer = peer.value;
    prefixes.received = '*';
    loadReceived();
} );

protocol.addEventListener( 'change', () => {
    prefixes.advertised = prefixes.received = '*';
    loadAdvertised();
    if( protocol.value === '' ) {
        loadReceived();
    }
    loadPeers();
} );

on( 'change', '#advertised_prefix', ( event, { value } ) => prefixes.advertised = value );
on( 'change', '#received_prefix', ( event, { value } ) => prefixes.received = value );

loadAdvertised();
loadReceived();

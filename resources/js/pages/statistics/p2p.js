/**
 * Statistics between two customers: a VLAN interface may have only one of the protocols.
 */
import { one, pageData } from '../../dom.js';
import { setOptions } from '../../dropdowns.js';

const interfaces = pageData( 'statistics/p2p' ); // with the address for each protocol, or null if it does not have that
const network    = one( '#select_network' );
const protocol   = one( '#select_protocol' );

network.addEventListener( 'change', () => {
    const { ipv4, ipv6 } = interfaces.find( ( { id } ) => String( id ) === network.value );
    const possible = [ ...( ipv4 ? [ { value: 'ipv4', text: 'IPv4' } ] : [] ), ...( ipv6 ? [ { value: 'ipv6', text: 'IPv6' } ] : [] ) ];
    setOptions( protocol, possible, possible.some( ( { value } ) => value === protocol.value ) ? protocol.value : possible[ 0 ]?.value );
} );

protocol.addEventListener( 'change', () => {
    const possible = interfaces.filter( vli => vli[ protocol.value ] );
    setOptions( network, possible.map( vli => ( { value: vli.id, text: `${vli.vlan} :: ${vli[ protocol.value ]}` } ) ), network.value );
} );

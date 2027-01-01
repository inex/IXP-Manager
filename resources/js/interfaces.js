/**
 * What the forms of interfaces have in common: the addresses of a VLAN, the ports of a switch, and MD5 secrets.
 */
import { make, on, one, show } from './dom.js';
import { setOptions } from './dropdowns.js';
import { request } from './requests.js';

const PROTOCOLS = { ipv4: 'IPv4', ipv6: 'IPv6' };

const address  = protocol => one( `#${protocol}address` );
const original = protocol => one( `#original-${protocol}address` ).value;

// --- addresses

/**
 * The free addresses of the VLAN that is chosen, and the one that the interface has now.
 *
 * @param {string} url
 * @param {boolean} keepOriginal choose the address of the interface also if this VLAN does not have it
 */
async function loadAddresses( url, keepOriginal ) {
    const vlan = one( '#vlanid' ).value;
    const fill = option => Object.keys( PROTOCOLS ).forEach( protocol => setOptions( address( protocol ), [ { value: '', text: option } ] ) );

    if( vlan === '' ) {
        fill( 'Select a VLAN above!' );
        return;
    }

    fill( 'Loading, please wait...' );
    Object.keys( PROTOCOLS ).forEach( protocol => show( one( `#alert-${protocol}address` ), false ) );
    try {
        const addresses = await request( `${url}/${vlan}/ip-addresses` );
        Object.entries( PROTOCOLS ).forEach( ( [ protocol, name ] ) => {
            const now  = original( protocol );
            const list = Object.values( addresses[ protocol ] ).filter( ip => ip.vliid === null || ip.address === now ).map( ip => ip.address );
            if( keepOriginal && now !== '' && !list.includes( now ) ) {
                list.push( now );
            }
            setOptions( address( protocol ), [ { value: '', text: `Choose an ${name} Address` }, ...list.map( ip => ( { value: ip, text: ip } ) ) ], list.includes( now ) ? now : '' );
        } );
    } catch( error ) {
        console.error( error );
        fill( 'ERROR' );
    }
}

/** Say where else an address is in use */
async function showOtherUses( url, select ) {
    const alert = one( `#alert-${select.id}` );
    const ip    = select.value;

    show( alert, false );
    if( ip === '' ) {
        return;
    }

    let uses;
    try {
        uses = Object.values( await request( url, { method: 'POST', data: { ip } } ) ).map( vli => `${ip} is in use by ${vli.cabbreviatedname} on ${vli.vname}` );
    } catch( error ) {
        console.error( error );
        uses = [ `Could not check if ${ip} is in use elsewhere` ];
    }
    if( select.value === ip && uses.length ) {
        alert.replaceChildren( make( 'ul', { class: 'mb-0' }, ...uses.map( use => make( 'li', {}, use ) ) ) );
        show( alert );
    }
}

// --- MD5 secrets

function randomString( length ) {
    const characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    return [ ...window.crypto.getRandomValues( new Uint32Array( length ) ) ].map( number => characters[ number % characters.length ] ).join( '' );
}

/** The first click copies the secret of the other protocol, if it has one, and the next makes a new one */
let lastSecret = null;
function makeSecret( protocol ) {
    const secret  = one( `#${protocol}bgpmd5secret` );
    const other   = one( `#${protocol === 'ipv4' ? 'ipv6' : 'ipv4'}bgpmd5secret` ).value.trim();
    const isEmpty = secret.value.trim() === '';
    const again   = lastSecret === protocol;

    lastSecret   = protocol;
    secret.value = ( isEmpty && other === '' ) || ( again && !isEmpty ) ? randomString( 12 ) : other;
}

/**
 * @param {{ vlans: string, used: string }} urls
 * @param {{ keepOriginal?: boolean }} options
 */
export function setUpVlanInterface( urls, { keepOriginal = false } = {} ) {
    one( '#vlanid' ).addEventListener( 'change', () => loadAddresses( urls.vlans, keepOriginal ) );
    if( one( '#vlanid' ).value !== '' ) {
        loadAddresses( urls.vlans, keepOriginal );
    }

    Object.keys( PROTOCOLS ).forEach( protocol => {
        address( protocol ).addEventListener( 'change', () => showOtherUses( urls.used, address( protocol ) ) );
        on( 'click', `#generator-${protocol}`, () => makeSecret( protocol ) );
    } );
}

// --- switch ports

async function loadPorts( url, from, to, types, now ) {
    setOptions( to, [ { value: '', text: 'Loading, please wait...' } ] );
    try {
        const { ports } = await request( `${url}/${from.value}/ports`, { data: { types, notAssignToPI: 1, piNull: 0 } } );
        const free      = Object.values( ports ).filter( port => port.pi_id === null || String( port.id ) === now );
        setOptions( to, [ { value: '', text: 'Choose a switch port' }, ...free.map( port => ( { value: port.id, text: `${port.name} (${port.type})` } ) ) ],
            free.some( port => String( port.id ) === now ) ? now : '' );
    } catch( error ) {
        console.error( error );
        setOptions( to, [ { value: '', text: 'ERROR' } ] );
    }
}

/**
 * The ports of the switch that is chosen, and of the one for a fanout port if the form has that.
 *
 * @param {{ url: string, types: Array<number>, fanoutTypes: Array<number> }} options the types of port to choose from
 */
export function setUpPhysicalInterface( { url, types, fanoutTypes } ) {
    [
        [ '#switch', '#switchportid', types, '#original-switch-port' ],
        [ '#switch-fanout', '#switch-port-fanout', fanoutTypes, '#original-switch-port-fanout' ],
    ].forEach( ( [ from, to, allowed, now ] ) => {
        const select = one( from );
        if( !select ) {
            return;
        }

        const load = () => loadPorts( url, select, one( to ), allowed, one( now ).value );
        select.addEventListener( 'change', load );
        if( select.value !== '' ) {
            load();
        }
    } );
}

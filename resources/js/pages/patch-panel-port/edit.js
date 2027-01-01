/**
 * Change, allocate or prewire a port. The switch, its port and the customer depend on each other.
 */
import { on, one, pageData, show } from '../../dom.js';
import { choose, setChoice, setOptions } from '../../dropdowns.js';
import { offerHeading } from '../../note-heading.js';
import { failed, request } from '../../requests.js';

const { id, isDuplex, isPrewired, isAllocating, heading, switches, customers, customerName, types, current, urls } = pageData( 'patch-panel-port/edit' );

const aSwitch    = one( '#switch' );
const switchPort = one( '#switch_port_id' );
const customer   = one( '#customer_id' );   // (not if it is being prewired)
const status     = one( '#pi_status' );     // (only if it is being allocated)

const LOADING       = [ { value: '', text: 'Loading please wait' } ];
const CHOOSE_PORT   = { value: '', text: 'Choose a switch port' };
const CHOOSE_SWITCH = { value: '', text: 'Choose a switch' };
const named         = ( { id: value, name } ) => ( { value, text: name } );
const showStatus    = visible => show( one( '#pi_status_area' ), visible );

// --- notes

[ one( '#notes' ), one( '#private_notes' ) ].filter( Boolean ).forEach( notes => offerHeading( notes, heading ) );

// --- duplex: the partner is the next port, if it can be

const duplex = one( '#duplex' );
if( duplex ) {
    const partner = one( '#partner_port' );
    const showPartner = () => show( one( '#duplex-port-area' ), duplex.checked );

    duplex.checked ||= isDuplex;
    showPartner();
    duplex.addEventListener( 'change', () => {
        if( duplex.checked ) {
            const next = String( id + 1 );
            setChoice( partner, [ ...partner.options ].some( ( { value } ) => value === next ) ? next : partner.options[ 1 ]?.value );
        }
        showPartner();
    } );
}

// --- the ports of a switch

async function loadPorts() {
    if( aSwitch.value === '' ) {
        setOptions( switchPort, [ CHOOSE_PORT ] );
        return;
    }

    setOptions( switchPort, LOADING );
    try {
        const url  = `${urls.switch}/${aSwitch.value}/${isPrewired ? 'switch-port-prewired' : 'switch-port-for-ppp'}`;
        const data = isPrewired ? { switchId: aSwitch.value } : { switchId: aSwitch.value, custId: customer.value };
        const ports = Object.values( ( await request( url, { method: 'POST', data } ) ).listPorts );

        // the one that this port has now is not free, but can be kept
        if( current && String( current.switchId ) === aSwitch.value && !ports.some( port => port.id === current.id ) ) {
            ports.push( current );
            ports.sort( ( a, b ) => a.id - b.id );
        }
        setOptions( switchPort, [ CHOOSE_PORT, ...ports.map( port => ( { value: port.id, text: `${port.name} (${types[ port.type ]})` } ) ) ] );
    } catch( error ) {
        setOptions( switchPort, [ { value: '', text: 'ERROR' } ] );
        failed( 'The ports of the switch could not be loaded. Please try again.', error );
    }
}
aSwitch.addEventListener( 'change', loadPorts );

// --- the customer that has the switch port

async function loadCustomer() {
    if( aSwitch.value === '' || switchPort.value === '' ) {
        return;
    }

    setOptions( customer, LOADING );
    try {
        const { customer: owner } = await request( `${urls.switchPort}/${switchPort.value}/customer` );
        setOptions( customer, owner.nb > 0 ? [ named( owner ) ] : [], owner.id );
    } catch( error ) {
        setOptions( customer, [] );
        failed( 'The customer of the switch port could not be loaded. Please try again.', error );
    }
}

async function loadStatus() {
    setChoice( status, '' );
    if( switchPort.value === '' ) {
        return;
    }

    try {
        const { pi } = await request( `${urls.switchPort}/${switchPort.value}/physical-interface` );
        showStatus( pi !== undefined );
        if( pi !== undefined ) {
            setChoice( status, pi.status );
        }
    } catch( error ) {
        failed( 'The status of the switch port could not be loaded. Please try again.', error );
    }
}

switchPort.addEventListener( 'change', () => {
    if( !isPrewired ) {
        loadCustomer();
    }
    if( isAllocating ) {
        loadStatus();
    }
} );

// --- the switches that a customer is on

customer?.addEventListener( 'change', async() => {
    setOptions( aSwitch, LOADING );
    setOptions( switchPort, [ CHOOSE_PORT ] );
    try {
        const { hasSwitches, switches: found } = await request( `${urls.customer}/${customer.value}/switches`, {
            method: 'POST', data: { cid: customer.value, patch_panel_id: one( '#patch_panel_id' ).value },
        } );
        const list = hasSwitches ? Object.values( found ) : [];
        setOptions( aSwitch, list.length ? [ CHOOSE_SWITCH, ...list.map( named ) ] : [] );
        if( list.length === 1 ) {
            choose( aSwitch, list[ 0 ].id );
        }
    } catch( error ) {
        setOptions( aSwitch, [] );
        failed( 'The switches of the customer could not be loaded. Please try again.', error );
    }
} );

// --- start again with all of them

on( 'click', '#reset-switch', event => {
    event.preventDefault();
    setOptions( aSwitch, [ CHOOSE_SWITCH, ...switches.map( named ) ] );
    setOptions( switchPort, [ CHOOSE_PORT ] );
    showStatus( false );
} );

on( 'click', '#resetCustomer', event => {
    event.preventDefault();
    setOptions( customer, [ { value: '', text: `Choose a ${customerName}` }, ...customers.map( named ) ] );
    if( aSwitch.value !== '' && switchPort.value === '' ) {
        loadPorts();
    }
    showStatus( false );
} );

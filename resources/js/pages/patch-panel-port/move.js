/**
 * Move what is on a port to another: a duplex port needs two that are free.
 */
import { one, pageData, show } from '../../dom.js';
import { setChoice, setOptions } from '../../dropdowns.js';
import { failed, request } from '../../requests.js';

const { id, isDuplex, url } = pageData( 'patch-panel-port/move' );
const panel  = one( '#patch_panel_id' );
const port   = one( '#port_id' );
const second = one( '#slave_id' );
let ports    = [];

async function loadPorts() {
    const selects = isDuplex ? [ port, second ] : [ port ];
    selects.forEach( select => setOptions( select, [ { value: '', text: 'Loading please wait' } ] ) );

    try {
        ports = Object.values( ( await request( `${url}/${panel.value}/${isDuplex ? 'free-duplex-port' : 'free-port'}`, { method: 'POST', data: { pppid: id } } ) ).ports );
    } catch( error ) {
        ports = [];
        failed( 'The ports could not be loaded. Please try again.', error );
    }

    const choices = list => [ { value: '', text: 'Choose a switch port' }, ...list.map( ( { id: value, name } ) => ( { value, text: name } ) ) ];
    setOptions( port, choices( ports ) );
    if( isDuplex ) {
        setOptions( second, choices( ports.filter( candidate => candidate.isDuplex === false ) ) );
    }
}

panel.addEventListener( 'change', loadPorts );
if( panel.value !== '' ) {
    loadPorts();
}

if( isDuplex ) {
    port.addEventListener( 'change', () => {
        const index  = ports.findIndex( ( { id: value } ) => String( value ) === port.value );
        const single = ports[ index ]?.isDuplex === false;
        show( one( '#area_slave' ), single );
        if( single ) {
            setChoice( second, ports[ index + 1 ]?.id );
        }
    } );
}

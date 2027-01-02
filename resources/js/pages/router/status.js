/**
 * The live status of each router. They are asked all at once, and the page shows each when it answers.
 */
import DataTable from 'datatables.net-bs5';
import { make, one, pageData, show } from '../../dom.js';
import { request } from '../../requests.js';

const { url, handles } = pageData( 'router/status' );

const cell       = ( handle, name ) => document.getElementById( `${handle}-${name}` );
const formatDate = date => new Date( date ).toLocaleString( 'sv-SE' );
const problem    = () => make( 'i', { class: 'badge text-bg-danger' }, 'Error' );
const refresh    = () => new DataTable.Api( '#router-list' ).rows().invalidate().draw(); // so that it can be sorted by what is new

const versions = {};
let fetched = 0, errors = 0;

async function sessions( handle ) {
    try {
        const { protocols } = await request( `${url}/${handle}/bgp-summary` );
        const states = Object.values( protocols ).map( ( { state } ) => state );
        cell( handle, 'bgp-sessions' ).textContent    = states.length;
        cell( handle, 'bgp-sessions-up' ).textContent = states.filter( state => state === 'up' ).length;
        refresh();
    } catch( error ) {
        console.warn( error );
        cell( handle, 'bgp-sessions' ).replaceChildren( problem() );
    }
}

async function status( handle ) {
    try {
        const { status, api } = await request( `${url}/${handle}/status` );
        cell( handle, 'version' ).textContent      = status.version;
        cell( handle, 'api-version' ).textContent  = api.version;
        cell( handle, 'last-updated' ).textContent = formatDate( status.last_reconfig );
        cell( handle, 'last-reboot' ).textContent  = formatDate( status.last_reboot );
        refresh();

        versions[ status.version ] = ( versions[ status.version ] ?? 0 ) + 1;
        one( '#fetched' ).textContent = ++fetched;
        sessions( handle );
    } catch( error ) {
        console.warn( error );
        one( '#fetched-errors' ).textContent = ++errors;
        cell( handle, 'version' ).replaceChildren( problem() );
    }
}

one( '#fetched-total' ).textContent = handles.length;
await Promise.all( handles.map( status ) );

one( '#fetched-alert' ).classList.replace( 'alert-info', errors ? 'alert-danger' : 'alert-success' );
one( '#daemon-stats' ).append( ...Object.entries( versions ).map( ( [ version, count ] ) => make( 'span', { class: 'badge text-bg-secondary me-2' }, `${version}:\u00a0\u00a0${count}` ) ) );
show( one( '#daemon-stats' ) );

/**
 * Add or change a customer, with what PeeringDB knows about them.
 */
import { choose } from '../../dropdowns.js';
import { all, notice, on, one, pageData, show } from '../../dom.js';
import { failed, request } from '../../requests.js';

const { associate, peeringDbUrl, irrdbUrl } = pageData( 'customer/edit' );
const field = id => document.getElementById( id );

// associate members have no peering details
function followType() {
    const isAssociate = field( 'type' ).value === associate;
    all( '.full-member-details' ).forEach( details => show( details, !isAssociate ) );
    [ 'autsys', 'nocemail', 'peeringemail' ].forEach( id => field( id ).required = !isAssociate );
}
field( 'type' ).addEventListener( 'change', followType );
followType();

// a reseller cannot be resold
const untick = id => {
    field( id ).checked = false;
    field( id ).dispatchEvent( new Event( 'change', { bubbles: true } ) );
};
on( 'change', '#isReseller:checked', () => untick( 'isResold' ) );
on( 'change', '#isResold:checked', () => untick( 'isReseller' ) );

function fill( id, value ) {
    if( value !== undefined && value !== null && value !== '' ) {
        field( id ).value = value;
        field( id ).classList.add( 'is-valid' );
    }
}

/** PeeringDB can have "RIPE::AS-EXAMPLE", where we have a dropdown with the sources */
async function fillMacro( macro ) {
    if( !macro?.includes( '::' ) ) {
        fill( 'peeringmacro', macro );
        return;
    }

    const [ source, asSet ] = macro.split( '::' );
    const irrdb = field( 'irrdb' );
    let option  = [ ...irrdb.options ].find( ( { text } ) => text.trim() === source );

    if( !option ) {
        const { id } = await request( irrdbUrl, { method: 'POST', data: { source, host: 'whois.radb.net', notes: 'Created during customer import from PeeringDB' } } );
        option = new Option( source, id );
        irrdb.append( option );
    }
    choose( irrdb, option.value );
    fill( 'peeringmacro', asSet );
}

const POLICIES = { Open: 'open', Restrictive: 'selective', Selective: 'selective', No: 'closed' };

async function fillFrom( net ) {
    fill( 'name', net.name );
    fill( 'abbreviatedName', net.name );
    fill( 'shortname', net.name.replace( /[^a-zA-Z0-9]+/g, '' ).toLowerCase().slice( 0, 10 ) );
    fill( 'datejoin', new Date().toLocaleDateString( 'sv-SE' ) ); // (2026-01-31)
    fill( 'corpwww', net.website );
    fill( 'autsys', net.asn );
    fill( 'maxprefixes', net.info_prefixes4 );
    fill( 'maxprefixesv6', net.info_prefixes6 );

    const nocs = ( net.poc_set ?? [] ).filter( ( { role } ) => role.toUpperCase() === 'NOC' );
    nocs.forEach( ( { phone, email } ) => {
        fill( 'nocphone', phone );
        fill( 'nocemail', email );
        fill( 'peeringemail', email );
    } );

    choose( field( 'peeringpolicy' ), POLICIES[ net.policy_general ] );
    await fillMacro( net.irr_as_set );
}

on( 'click', '#btn-populate', async( event, button ) => {
    const asn = field( 'asn-search' ).value.trim();
    if( !/^\d+$/.test( asn ) ) {
        return;
    }

    button.disabled = true;
    one( '#error-message' )?.remove();
    try {
        const { net, error } = await request( `${peeringDbUrl}/${asn}` );
        if( net ) {
            await fillFrom( net );
        } else {
            const message = notice( 'danger', error );
            message.id = 'error-message';
            one( '#form' ).prepend( message );
        }
    } catch( error ) {
        failed( 'The details could not be loaded from PeeringDB. Please try again.', error );
    }
    button.disabled = false;
} );

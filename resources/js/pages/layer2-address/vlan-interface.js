/**
 * Add a MAC address to a VLAN interface.
 */
import { askFor } from '../../dialogs.js';
import { on, pageData } from '../../dom.js';
import { failed, request } from '../../requests.js';
import './view.js';

const { url, id } = pageData( 'layer2-address/vlan-interface' );

on( 'click', '#add-l2a', async event => {
    event.preventDefault();

    const mac = await askFor( 'Enter a MAC Address.', { accept: 'Create' } );
    if( mac === null ) {
        return;
    }

    try {
        await request( url, { method: 'POST', data: { vlan_interface_id: id, mac } } );
        window.location.reload(); // (which says if it was added)
    } catch( error ) {
        failed( "Couldn't add MAC address. API / AJAX / network error", error );
    }
} );

/**
 * Ask to register with the IXP Manager community, if an infrastructure in the list is not.
 */
import { one, pageData, show } from '../../dom.js';
import { request } from '../../requests.js';

const { url, ids } = pageData( 'infrastructure/list' );

try {
    const registered = await request( url );
    show( one( '#infra_reg_banner' ), ids.some( id => !registered.includes( id ) ) );
} catch( error ) {
    console.log( 'Could not fetch the registered instances from www.ixpmanager.org', error.message );
}

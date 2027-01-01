/**
 * The same IXP in the databases of IX-F and PeeringDB. The form can be sent when both have been loaded.
 */
import { loadDirectory } from '../../directories.js';
import { one, pageData } from '../../dom.js';

const { ixf, peeringdb } = pageData( 'infrastructure/edit' );

await Promise.all( [
    loadDirectory( one( '#ixf_ix_id' ), { ...ixf, source: 'IX-F', item: 'IXP' }, ixp => ( { value: ixp.ixf_id, text: ixp.name } ) ),
    loadDirectory( one( '#peeringdb_ix_id' ), { ...peeringdb, source: 'PeeringDB', item: 'IXP' }, ixp => ( { value: ixp.pdb_id, text: ixp.name } ) ),
] );

one( '#btn-submit' ).disabled = false;

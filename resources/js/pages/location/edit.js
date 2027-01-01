/**
 * The same facility in PeeringDB. The form can be sent when that has been loaded.
 */
import { loadDirectory } from '../../directories.js';
import { one, pageData } from '../../dom.js';

await loadDirectory( one( '#pdb_facility_id' ), { ...pageData( 'location/edit' ), source: 'PeeringDB', item: 'facility' }, ( { id, name } ) => ( { value: id, text: name } ) );

one( '#btn-submit' ).disabled = false;

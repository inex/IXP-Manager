import { one, pageData } from '../../dom.js';
import { setUpVlanInterface } from '../../interfaces.js';

// a duplicate on another VLAN keeps the addresses
setUpVlanInterface( pageData( 'interfaces/vlan' ).urls, { keepOriginal: one( '#duplicate' ).value === '1' } );

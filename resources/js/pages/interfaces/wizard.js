import { pageData } from '../../dom.js';
import { setUpPhysicalInterface, setUpVlanInterface } from '../../interfaces.js';

const { urls, ports } = pageData( 'interfaces/wizard' );

setUpPhysicalInterface( ports );
setUpVlanInterface( urls );

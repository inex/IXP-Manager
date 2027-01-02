import { one, pageData } from '../../dom.js';
import { setUpPhysicalInterface } from '../../interfaces.js';

setUpPhysicalInterface( pageData( 'interfaces/physical' ) );

// the server is told if a fanout port was wanted (only if this exchange has resellers)
const fanout = one( '#fanout' );
if( fanout ) {
    const tell = () => one( '#fanout-checked' ).value = fanout.checked ? 1 : 0;
    fanout.addEventListener( 'change', tell );
    tell();
}

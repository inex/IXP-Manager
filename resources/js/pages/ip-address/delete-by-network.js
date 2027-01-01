/**
 * The addresses on the page are those of the network that was searched for. If another is typed, they cannot be deleted until
 * it has been searched for too.
 */
import { one } from '../../dom.js';

const network = one( '#network' );
const button  = one( '#delete' );

if( button ) {
    const check = () => {
        const changed = network.value.trim() !== network.dataset.original;
        button.classList.toggle( 'disabled', changed );
        button.setAttribute( 'aria-disabled', changed );
    };

    network.addEventListener( 'input', check );
    window.addEventListener( 'pageshow', check ); // (browsers keep what was typed when going back)
    check();
}

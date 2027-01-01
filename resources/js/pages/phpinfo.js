/**
 * The frame is as high as what is in it.
 */
import { one } from '../dom.js';

const frame = one( '#if-phpinfo' );
const fit   = () => frame.style.height = `${frame.contentDocument.documentElement.scrollHeight}px`;
frame.addEventListener( 'load', fit );
if( frame.contentDocument?.readyState === 'complete' ) {
    fit();
}

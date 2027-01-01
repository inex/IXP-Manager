// IP Address
import { Address4, AddressError } from 'ip-address';
window.Address4 = Address4;
window.AddressError = AddressError;

// jQuery
import $ from './init-jquery';
import select2 from 'select2';

window.$ = window.jQuery = $;
select2(window, $);
$.fn.select2.defaults.set( 'theme', 'bootstrap-5' );
$.fn.select2.defaults.set( 'width', '100%' );

// Bootstrap: as jQuery is there, it also adds its jQuery functions, e.g. $( '#x' ).modal( 'show' )
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

// Bootbox
import bootbox from 'bootbox';
window.bootbox = bootbox;

// Lists, with DataTables
import * as lists from './lists.js';

// What the scripts of pages can use
window.ixp = { ...lists };

// IXP Manager custom logic
import './ixp-functions.js';
import './ixp-manager.js';

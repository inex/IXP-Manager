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

// What all pages share, and what their own scripts can use
import * as confirm from './confirm.js';
import * as dialogs from './dialogs.js';
import * as lists from './lists.js';
import * as menus from './menus.js';
import * as requests from './requests.js';
import './forms.js';
import './lookups.js';

window.ixp = { ...confirm, ...dialogs, ...lists, ...menus, ...requests };

// The scripts that still use jQuery for requests
$.ajaxSetup( { headers: { 'X-CSRF-TOKEN': document.querySelector( 'meta[name="csrf-token"]' )?.content } } );

// IXP Manager custom logic
import './ixp-functions.js';
import './ixp-manager.js';

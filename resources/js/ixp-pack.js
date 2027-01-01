// IP Address
import { Address4, AddressError } from 'ip-address';
window.Address4 = Address4;
window.AddressError = AddressError;

// jQuery
import $ from './init-jquery';

window.$ = window.jQuery = $;

// Bootstrap
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

// Bootbox
import bootbox from 'bootbox';
window.bootbox = bootbox;

// What all pages share, and what their own scripts can use
import * as confirm from './confirm.js';
import * as dialogs from './dialogs.js';
import * as dropdowns from './dropdowns.js';
import * as lists from './lists.js';
import * as menus from './menus.js';
import * as requests from './requests.js';
import './forms.js';
import './lookups.js';

window.ixp = { ...confirm, ...dialogs, ...dropdowns, ...lists, ...menus, ...requests };

// The scripts that still use jQuery also use it for Bootstrap, e.g. $( '#x' ).modal( 'show' )
[ bootstrap.Modal, bootstrap.Popover, bootstrap.Tab, bootstrap.Tooltip ].forEach( plugin => {
    $.fn[ plugin.NAME ] = plugin.jQueryInterface;
    $.fn[ plugin.NAME ].Constructor = plugin; // (Bootbox asks for its version)
} );

// The scripts that still use jQuery expect Select2. This goes with the last of them.
$.fn.select2 = function() {
    this.addClass( 'chzn-select' );
    dropdowns.setUpDropdowns();
    return this;
};
$( document ).on( 'change.select2', 'select', function() { dropdowns.refreshDropdown( this ); } );

// The scripts that still use jQuery for requests
$.ajaxSetup( { headers: { 'X-CSRF-TOKEN': document.querySelector( 'meta[name="csrf-token"]' )?.content } } );

// IXP Manager custom logic
import './ixp-functions.js';
import './ixp-manager.js';

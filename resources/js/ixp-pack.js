/**
 * What every page needs. The script of one page is in pages/, and is loaded with the template layouts/page-script.
 *
 * Skins can use these in their own scripts: bootstrap, and everything that the modules below export as ixp, e.g.
 * ixp.ask( 'Delete', 'Are you sure?' ). Such a script needs type="module", to run after this.
 */
import * as bootstrap from 'bootstrap';
import * as confirm from './confirm.js';
import * as dialogs from './dialogs.js';
import * as dom from './dom.js';
import * as dropdowns from './dropdowns.js';
import * as forms from './forms.js';
import * as lists from './lists.js';
import * as menus from './menus.js';
import * as requests from './requests.js';
import * as uploads from './uploads.js';
import './lookups.js';
import './theme.js';

window.bootstrap = bootstrap;
window.ixp       = { ...confirm, ...dialogs, ...dom, ...dropdowns, ...forms, ...lists, ...menus, ...requests, ...uploads };

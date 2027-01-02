/**
 * The routers of the looking glass: a whole row is a link, and the tabs open when the mouse is over them.
 */
import { Tab } from 'bootstrap';
import { all, on } from '../../dom.js';

on( 'click', '.table-router tbody tr', ( event, { dataset } ) => window.location.href = dataset.href );

all( '[data-bs-toggle="tab"], [data-bs-toggle="pill"]' ).forEach( tab => tab.addEventListener( 'mouseenter', () => Tab.getOrCreateInstance( tab ).show() ) );

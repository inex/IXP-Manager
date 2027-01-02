/**
 * Show or hide the results of each status.
 */
import { all, on, show } from '../../dom.js';

function filterResults() {
    all( '.result-toggle' ).forEach( ( { dataset, classList } ) =>
        all( `.result-line[data-status="${dataset.status}"]` ).forEach( line => show( line, !classList.contains( 'severity-disabled' ) ) ) );

    // without those that have nothing left to show
    all( '.result-set' ).forEach( set => {
        const lines = all( '.result-line', set );
        show( set, lines.length === 0 || lines.some( line => !line.classList.contains( 'd-none' ) ) );
    } );
}

on( 'click', '.result-toggle', ( event, button ) => {
    button.classList.toggle( 'severity-disabled' );
    filterResults();
} );
filterResults();

/**
 * Dropdowns that can be searched, using Tom Select.
 *
 * Add one of these classes to a <select>:
 *
 *     chzn-select                search the options
 *     chzn-select-deselect       ... and clear the choice
 *     chzn-select-tag            ... and type something that is not in the list
 *     chzn-select-deselect-tag   both
 *
 * What is shown if nothing is chosen is the text of the option without a value, or data-placeholder="...".
 *
 * Scripts only need the <select> itself. If its options change, the dropdown follows. After changing what is chosen, call
 * refreshDropdown( select ), or use choose(), setChoice() and setOptions() which do so.
 */
import TomSelect from 'tom-select/base';
import clearButton from 'tom-select/plugins/clear_button/plugin.js';
import dropdownInput from 'tom-select/plugins/dropdown_input/plugin.js';
import { all, make, one } from './dom.js';

TomSelect.define( 'clear_button', clearButton );
TomSelect.define( 'dropdown_input', dropdownInput );

/**
 * Tom Select moves the option that is chosen to the end of the <select>. Leave them in their order.
 *
 * It also lists an option without a value that cannot be chosen, such as "Choose a switch". It is only for the field itself.
 */
class Dropdown extends TomSelect {
    search( query ) {
        const result = super.search( query );
        result.items = result.items.filter( ( { id } ) => id !== '' || !this.options[ id ]?.disabled );
        return result;
    }

    updateOriginalInput( options = {} ) {
        if( this.input.multiple ) {
            super.updateOriginalInput( options );
            return;
        }

        const value = this.items[ 0 ] ?? '';
        if( ![ ...this.input.options ].some( option => option.value === value ) ) {
            value === '' ? this.input.prepend( new Option( '', '' ) ) : this.input.append( new Option( value, value ) ); // (one that was typed)
        }
        if( this.input.value !== value ) { // (there may be two without a value, such as "Choose..." and "All")
            this.input.value = value;
        }

        if( this.isSetup && !options.silent ) {
            this.trigger( 'change', this.getValue() );
        }
    }
}

const SELECTOR = 'select.chzn-select, select.chzn-select-tag, select.chzn-select-deselect, select.chzn-select-deselect-tag';

/** That of the <select>, or its option without a value */
const placeholder = select => select.dataset.placeholder ?? [ ...select.options ].find( ( { value } ) => value === '' )?.text ?? '';

/** Show what is now in a <select> */
export function refreshDropdown( select ) {
    const dropdown = select.tomselect;
    if( dropdown ) {
        dropdown.clearOptions( () => false );
        dropdown.sync();

        // what it shows if nothing is chosen may have changed from "loading" to "choose one"
        one( '.items-placeholder', dropdown.control ).placeholder = placeholder( select );
        select.disabled ? dropdown.disable() : dropdown.enable();
    }
}

/** Show an option as chosen, without telling what depends on it */
export function setChoice( select, value ) {
    select.value = value ?? '';
    refreshDropdown( select );
}

/** Choose an option by its value, as if someone had: what depends on it is told */
export function choose( select, value ) {
    setChoice( select, value );
    select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/**
 * Replace the options, without telling what depends on them.
 *
 * @param {Element} select
 * @param {Array<{ value: *, text: string }>} options
 * @param {*} chosen a value
 */
export function setOptions( select, options, chosen = '' ) {
    select.replaceChildren( ...options.map( ( { value, text } ) => new Option( text, value ) ) );
    select.value = chosen ?? '';
    refreshDropdown( select );
}

function setUp( select ) {
    const has   = name => select.classList.contains( name );
    const clear = has( 'chzn-select-deselect' ) || has( 'chzn-select-deselect-tag' );

    select.classList.add( 'form-select' );

    const dropdown = new Dropdown( select, {
        plugins: [ 'dropdown_input', ...( clear ? [ 'clear_button' ] : [] ) ],
        create: has( 'chzn-select-tag' ) || has( 'chzn-select-deselect-tag' ),
        createOnBlur: has( 'chzn-select-tag' ) || has( 'chzn-select-deselect-tag' ),
        allowEmptyOption: !clear,     // such as "Choose a switch", to go back to it
        maxOptions: null,
        shouldLoad: () => true,       // to also say that there is nothing to choose from before something is searched for
        placeholder: placeholder( select ),
        sortField: [ { field: '$order' } ],
        render: {
            no_results: ( { input } ) => make( 'div', { class: 'no-results' }, input ? 'No results found' : 'There is nothing to choose from' ),
        },
    } );

    // the same text in the search box as in the field above it would be confusing
    dropdown.settings.placeholder      = 'Search...';
    dropdown.control_input.placeholder = 'Search...';

    // the browser's own change, e.g. when it fills in a form again after going back
    select.addEventListener( 'change', () => {
        if( dropdown.getValue() !== select.value ) {
            refreshDropdown( select );
        }
    } );

    // scripts that change the options, or disable it
    const observer = {
        watch: new MutationObserver( () => {
            observer.pause();
            refreshDropdown( select );
            observer.resume();
        } ),
        pause: () => observer.watch.disconnect(),
        resume: () => observer.watch.observe( select, { childList: true, attributes: true, attributeFilter: [ 'disabled' ] } ),
    };
    observer.resume();
}

/**
 * Set up the dropdowns in an element: call this after adding one to a page.
 */
export function setUpDropdowns( container = document ) {
    all( SELECTOR, container ).filter( select => !select.tomselect ).forEach( setUp );
}

setUpDropdowns();

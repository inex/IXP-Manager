<script type="module">
    const switchArray = {!! \Illuminate\Support\Js::encode( $switches ) !!};

    //////////////////////////////////////////////////////////////////////////////////////
    // we'll need these handles to html elements in a few places:

    const dd_speed              = $( '#speed' );
    const dd_duplex             = $( '#duplex' );
    const dd_type               = $( '#type' );
    const dd_switch_a           = $( "#switch-a" );
    const dd_switch_b           = $( "#switch-b" );
    const cb_enabled            = $( "#enabled" );
    const input_subnet          = $( '#ipv4_subnet' );
    const input_description     = $( "#description" );
    const input_graph_title     = $( "#graph_title" );
    const div_stp               = $( '#stp-div' );
    const div_core_link_area    = $( "#core-links-area" );
    const div_message_cl        = $( "#message-cl" );
    const div_l3_lag            = $( '#l3-lag-area' );
    const class_lag_area        = $( '.lag-area' );

    $( document ).ready( function() {
        $( 'label.col-lg-2' ).removeClass( 'col-lg-2' );

        // display the core link form when the page load
        if( dd_type.val() ) { displayCoreLinks( "onLoad" ) }

        // instantiate Select2 dropdowns
        dd_speed.select2();
        dd_duplex.select2();
    });

    //////////////////////////////////////////////////////////////////////////////////////
    // action bindings:

    /**
     * display the core link form depending on the core bundle type selected
     */
    dd_type.change( () => { displayCoreLinks( "onChange" ); } );

    /**
     * add a new core link to the core bundle
     */
    $( "#add-new-core-link" ).click( () => { loadBundleLinkSection( 'addBtn' ); } );

    /**
     * Allow to set the value of the core bundle 'enabled' checkbox to the core links enable checkboxes
     */
    cb_enabled.click( () => { cb_enabled.is(":checked") ? $( ".enabled-cl" ).attr( 'checked', true ) :  $( ".enabled-cl" ).attr( 'checked', false ) } );

    /**
     * check if the subnet is valid ( only for L3-LAG)
     */
    $(document).on( 'blur', ".subnet" ,function( e ){ checkSubnet( $( this ) ) } );

    /**
     * set description value in the graph name input if this one is empty
     */
    input_description.blur( function() {
        if( input_graph_title.val() === '' ){
            input_graph_title.val( input_description.val() );
        }
    });

    /**
     * Check if the inputs have been set before submitting the form
     *
     * Check the Core bundle subnet if the core bundle type is L3 LAG
     *
     * Check if the Core link(s) switch ports have been selected
     *
     * Check if the core link speed has been set
     */
    $('#core-bundle-submit-btn').click(function() {
        $( ".message" ).html( '' );

        if( parseInt( dd_type.val() ) === {!! \IXP\Models\CoreBundle::TYPE_L3_LAG !!} && input_subnet.val() !== '' ) {
            if( !validSubnet( input_subnet.val() ) ) {
                $("#message-cb").html(`<div class='alert alert-danger' role='alert'>The subnet ${input_subnet.val()} is not valid! </div>` );
                $("html, body").animate({ scrollTop: 0 }, "slow");
                return false;
            }
        }

        div_core_link_area.find( ".sp-dd" ).each( function( index, input ) {
             if ( !$ ( input ).val() ) {
                 let div_message = $( input ).parents().find( ".message-new-cl" );
                 div_message.append("<div class='alert alert-danger' role='alert'>You need to select switch ports.</div>");
                 $('html, body').animate( { scrollTop: div_message.offset().top }, 'slow');
                 return false;
             }
        });

        if( !dd_speed.val() ){
            div_message_cl.append( "<div class='alert alert-danger' role='alert'>You need to select a speed.</div>" );
            $('html, body').animate( { scrollTop:div_message_cl.offset().top }, 'slow' );
            return false;
        }

        return true;
    });

    /**
     * Event onchange on the Switches dropdown
     *
     * Set the Switch ports list to the dedicated dropdown
     *
     * Set the list of switches to the switch dropdown of the other side
     */
    $( document ).on( 'change', '.switch-dd' ,function( e ) {
        e.preventDefault();
        let sside = $( this ).attr( "data-value" );

        setSwitchPort( sside , $( "#core-links-area .core-link-form:last" ) , false );

        setDropDownSwitchSideX( sside );

        $( `#hidden-switch-${sside}` ).val( $( this ).val() );
    });

    /**
     * Event onchange on the switch ports dropdown
     */
    $( document ).on( 'change', '.sp-dd' ,function( e ) {
        e.preventDefault();
        let sside   = $( this ).attr( "data-value-side" );
        let hidden_sp = $( this ).closest( '.core-link-form' ).find( `.hidden-sp-${sside}` );

        // set the switch port dropdown value the hidden input
        hidden_sp.val( $( this ).val() );
    });

    /**
     * Delete a core link from
     */
    $( document ).on( 'click', '.delete-core-link' ,function( e ) {
        e.preventDefault();
        let currentCoreLinkForm     = $( this ).closest( '.core-link-form' );
        let previousCoreLinkForm    = currentCoreLinkForm.closest( '.core-link-form' ).prev();

        disableDropDown( previousCoreLinkForm , false );

        // delete the current core link form
        currentCoreLinkForm.remove();

        // allow the click on the delete button for the previous core link
        previousCoreLinkForm.find( '.delete-core-link' ).prop( 'disabled', false );

    });

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    ///
    /// Functions
    ///

    /**
     * Display Core link area and set value to input depending on the type selected
     */
    function displayCoreLinks( action ) {
        div_core_link_area.html( '' );
        $("#div-links").show( );

        actionForL3Lag();
        actionForLxLag();

        parseInt( dd_type.val() ) === {!! \IXP\Models\CoreBundle::TYPE_L2_LAG !!} ? div_stp.slideDown() : div_stp.slideUp();

        loadBundleLinkSection( action );
    }

    /**
     * Check if the core link form is valid
     */
    function checkClError( action , bundleType, subnet , previousElement ) {

        let currentMessage = previousElement.find( ".message-new-cl" );

        if( action === 'addBtn' ) {
            // check if the switch port for side A and B are set
            if( !dd_switch_a.val() || !dd_switch_b.val()  ){
                div_message_cl.append( "<div class='alert alert-danger' role='alert'>Please select Switches for Side A and B.</div>" );
                $('html, body').animate({ scrollTop:div_message_cl.offset().top }, 'slow' );
                return true;
            }

            // check if the switch port for side A and B are set
            if( !previousElement.find( ".sp-a" ).val() || !previousElement.find( ".sp-b" ).val() ) {
                currentMessage.append( "<div class='alert alert-danger' role='alert'>Please select Switch Ports for Side A and B.</div>" );
                $('html, body').animate({ scrollTop:currentMessage.offset().top }, 'slow' );
                return true;
            }

            // check if the subnet is valid
            if( subnet ) {
                if( !validSubnet( subnet ) ){
                    currentMessage.append(  "<div class='alert alert-danger' role='alert'>The subnet " + subnet + " is not valid! </div>" );
                    $('html, body').animate({ scrollTop:currentMessage.offset().top }, 'slow' );
                    return true;
                }
            }
        }

        if( !bundleType ) {
            previousElement.find( ".message-new-cl" ).append(  "<div class='alert alert-danger' role='alert'>Please select a bundle type.</div>" );
            return true;
        }

        return false;
    }

    function initializeNewCoreLink( element, old_nb_link ) {
        let nb_link = $( ".core-link-form" ).length;

        element.find( ".sp-dd" ).select2( { width: '100%' } );
        element.find( ".title-new-cl" ).html( `Link ${nb_link}:` );
        element.find( ".message-new-cl" ).attr( "id",  `message-${nb_link}` );
        element.find( ".delete-core-link" ).attr( "id",  `delete-cl-${nb_link}` );

        if( old_nb_link < 1 ){
            element.find( ".delete-core-link" ).remove();
        }

        setDetailInputName( element, nb_link );
    }

    /**
     *  Set the name to all the inputs, indexed by their order in the DOM
     * */
    function setDetailInputName( element, nb_link ) {
        element.find( ".cl-input" ).each( function( index, input ) {
            $( input ).attr( 'name' , `cl-details[${nb_link}][${$( input ).attr( "data-value" )}]` );
            $( input ).attr( 'id' , $( input ).attr( "data-value" ) + "-" + nb_link  );
        });
        $( ".checkbox-cl-hidden" ).removeAttr( "id" )
    }

    /**
     * Function adding a new core link form in the core links area
     */
    function loadBundleLinkSection( action ) {
        // store the last value
        let old_nb_link = $( ".core-link-form" ).length;

        let previous_core_link_form = $( "#core-links-area .core-link-form:last" );

        let bundleType  = parseInt( dd_type.val() );
        let enabled     = !!cb_enabled.is(':checked');
        let subnet      = $( "#subnet-" + old_nb_link  ).val() ? $( "#subnet-" + old_nb_link  ).val() : null ;

        $( ".message" ).html( '' );

        if( !checkClError( action, bundleType, subnet, previous_core_link_form ) ) {
            // clone the default core link form in order to insert it as a new Core link form in the dedicated zone
            let new_core_link_form = $( "#core-link-example" ).clone();

            // deleting the id of the new core link to not mixed it up with the default one
            new_core_link_form.addClass( "core-link-form" ).removeAttr( "id" );

            // if the bundle type is not Type ECMP, delete the BFD and Subnet inputs from the core link form
            if( bundleType !== {!! \IXP\Models\CoreBundle::TYPE_ECMP !!} ){
                new_core_link_form.find( ".type-ecmp-only" ).remove();
            }

            new_core_link_form.find( '.enabled-cl' ).attr( "checked", enabled );

            // insert the new core link form in the dedicated areaa
            new_core_link_form.appendTo( "#core-links-area" );

            // store number of core link adding the new one
            let nb_link = $( ".core-link-form" ).length;

            // initialize the ne core link form
            initializeNewCoreLink( new_core_link_form, old_nb_link );

            // Set values to the switch port side A if the Switch side A is set
            if( dd_switch_a.val() ){
                setSwitchPort( 'a', new_core_link_form, action, false );
            }

            // Set values to the switch port side B if the Switch side B is set
            if( dd_switch_b.val() ){
                setSwitchPort( 'b', new_core_link_form , action, false );
            }

            // event when the add button has been clicked
            if( action === 'addBtn' ){
                // disable the switch/switchport dropdown (side A/B) of the previous core link
                disableDropDown( previous_core_link_form, true );

                // disable the delete button of the previous core link
                previous_core_link_form.find( ".delete-core-link" ).prop( 'disabled', true );

                // set the setting from the first core link to the new one
                setSettingsToLinks( previous_core_link_form, new_core_link_form );

                if( subnet ) {
                    // set the next valid subnet to the new core link
                    setNextSubnet( new_core_link_form , subnet );
                }
            }

            // display the new core link ready to use
            new_core_link_form.show();
        }
    }

    /**
     * set data to the switch port dropdown when we select a switcher
     */
    function setSwitchPort( sside, core_link_form, action, edit )
    {
        let datas;
        let switchId = $( "#switch-" + sside ).val();

        if( $( ".core-link-form" ).length > 0 || edit ) {
            let dd_switch_port = core_link_form.find( `.sp-${ sside }` );
            dd_switch_port.html( `<option value="">Loading please wait</option>\n` ).trigger( 'change.select2' );

            if( switchId != null && switchId !== '' ) {
                let url = "{!! url( '/admin/api/v4/switch' ) !!}/" + switchId + "/ports";

                // query for switch ports used on this side so they can be excluded from results
                let selectedSps = $(`[id=sp-${sside}] :selected`).map(function () {
                    return this.value;
                }).get().filter(function (v) { return v !== ''; });

                datas = {
                    types : [ {!! \IXP\Models\SwitchPort::TYPE_UNSET !!}, {!! \IXP\Models\SwitchPort::TYPE_CORE !!} ],
                    notAssignToPI: true,
                    piNull: true,
                    spIdsExcluded : !edit ? selectedSps : []
                };

                $.ajax( url , {
                    data: datas,
                    method: "GET",
                    _token : "{!! csrf_token() !!}"
                })
                    .done( function( data ) {
                        let options = `<option value="">Choose a switch port</option>\n`;

                        $.each( data.ports, function( key, value ){
                            let swPortName = htmlEntities(value.name);
                            options += `<option value="${value.id}">${swPortName} (${value.type})</option>\n`;
                        });

                        dd_switch_port.html( options );

                        if( action === 'addBtn' ) {
                            selectNextSwitchPort( dd_switch_port, sside );
                        }
                    })
                    .fail( function() {
                        alert( `Error running ajax query for ${url}` );
                        throw new Error( `Error running ajax query for ${url}` );
                    })
                    .always( function() {
                        dd_switch_port.trigger('change.select2');
                    });
            }
        }
    }

    /**
     * Select the switch port depending of the previous core links
     */
    function selectNextSwitchPort( dd_switch_port , side ) {
        let previous_dd_sp = dd_switch_port.closest( '.core-link-form' ).prev().find( `.sp-${side}` );
        let sp_val = previous_dd_sp.find( ":selected" ).next().val();

        dd_switch_port.val( sp_val );
        dd_switch_port.closest( '.core-link-form' ).find( `.hidden-sp-${side}` ).val( sp_val );
    }

    /**
     * Copy the switch dropdown from the side A to B excluding the switch selected in side A
     */
    function setDropDownSwitchSideX( sid ) {
        let otherSwitch, currentSwitch;

        if( sid === 'a' ) {
            otherSwitch     = dd_switch_b;
            currentSwitch   = dd_switch_a;
        } else {
            otherSwitch     = dd_switch_a;
            currentSwitch   = dd_switch_b;
        }

        let options = "";
        let oldvalue = otherSwitch.val();

        if( oldvalue == null || oldvalue === '' ) {
            options = `<option value="">Choose a switch</option>\n`;
        }

        jQuery.each( switchArray, function( id , val ) {
            let select = '';

            if( oldvalue != null && val.id === parseInt( oldvalue ) ) {
                select = `selected= 'selected'`;
            }

            if( val.id !== parseInt( currentSwitch.val() ) ){
                let switchName = htmlEntities(val.name);
                options += `<option ${select} value="${val.id}">${switchName}</option>\n`;
            }
        });

        otherSwitch.html( options ).trigger('change.select2');
    }

    /**
     * Disable or enable the switch/switch port of the both side
     */
    function disableDropDown( element, disable ) {
        if( $( ".core-link-form" ).length <= 2 ){
            $( ".switch-dd" ).prop( 'disabled', disable ).trigger( 'change.select2' );
        }

        $( element ).find( ".sp-dd" ).prop( 'disabled', disable ).trigger( 'change.select2' );
    }

    /**
     * Set the BFD and ENABLED input with the first core link value
     */
    function setSettingsToLinks( previousCoreLinkForm, new_core_link_form ) {
        if( previousCoreLinkForm.find( '.bfd' ).is( ':checked' ) ) {
            new_core_link_form.find( '.bfd').prop( 'checked', true );
        }

        if( previousCoreLinkForm.find( '.enabled-cl' ).is( ':checked') ) {
            new_core_link_form.find( '.enabled-cl' ).prop(' checked', true );
        }
    }

    /**
     * set the next valid subnet to the new core link form
     */
    function setNextSubnet( new_core_link_form , subnet ){

        // 1. Validate before instantiating
        if (!Address4.isValid(subnet)) {
            new_core_link_form.find('.message-new-cl').html(
                `<div class='alert alert-danger' role='alert'>The subnet ${subnet} is not valid!</div>`
            );
            return false;
        }

        const address = new Address4(subnet);
        const nextAddressStart = Address4.fromBigInt(address.endAddress().bigInt() + 1n);

        // Construct the next subnet address
        const nextAddress = new Address4(`${nextAddressStart.correctForm()}/${address.subnetMask}`);
        
        
        new_core_link_form.find( '.subnet' ).val( nextAddress.address );
    }

    /**
     * Display or hide the L3 lag area depending on the type selected
     * Change property of the subnet input as required or not
     */
    function actionForL3Lag() {
        let required;

        if( parseInt( dd_type.val() ) === {!! \IXP\Models\CoreBundle::TYPE_L3_LAG !!} ) {
            div_l3_lag.slideDown();
            required = true ;
        } else {
            div_l3_lag.slideUp();
            required = false ;
        }
        input_subnet.prop( 'required', required );
    }

    /**
     * Display or hide the lag area depending on the type selected
     * Change input properties as required or not (virtual Interface name/physical interface channel number)
     */
    function actionForLxLag() {
        let required;

        if( parseInt( dd_type.val() ) === {!! \IXP\Models\CoreBundle::TYPE_L3_LAG !!} || parseInt( dd_type.val() ) === {!! \IXP\Models\CoreBundle::TYPE_L2_LAG !!} ) {
            class_lag_area.slideDown();
            required = true ;
        } else{
            class_lag_area.slideUp();
            required = false ;
        }
        $( '.input-lx-lag' ).prop( 'required', required );
    }

</script>
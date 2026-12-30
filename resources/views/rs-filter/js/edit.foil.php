<script type="module">
    /////////////////////////////////////////////////////////////////////////////////////
    // we'll need these handles to html elements in a few places:
    const dd_peer                   = $( "#peer_id" );
    const dd_vlan                   = $( "#vlan_id" );
    const dd_protocol               = $( "#protocol" );

    // the chosen prefixes, to show them again whenever their inputs are recreated
    const prefixes = <?= \Illuminate\Support\Js::encode( $t->prefixes ) ?>;

    //////////////////////////////////////////////////////////////////////////////////////
    // action bindings:
    dd_vlan.change( () => { setCustomer(); } );
    dd_peer.change( () => {
        // these are the prefixes of the peer
        prefixes.received = '*';
        setReceivedPrefixes();
    } );

    $( '#area_advertised_prefix' ).on( 'change', '#advertised_prefix', function() { prefixes.advertised = $( this ).val(); } );
    $( '#area_received_prefix' ).on( 'change', '#received_prefix', function() { prefixes.received = $( this ).val(); } );

    dd_protocol.change(function() {
        // a prefix is of one protocol
        prefixes.advertised = prefixes.received = '*';
        setAdvertisePrefixes();
        setCustomer();
        disablePrefixesInput( $(this).val() );
    });

    $( document ).ready(function() {
        setAdvertisePrefixes()
        setReceivedPrefixes();
    });

    /**
     * set data to the peers dropdown depending on the vlan and protocol
     */
    function setCustomer() {
        let selectedPeer = dd_peer.val();

        let url = "<?= route( 'customer@byVlanAndProtocol' )?>";
        dd_peer.html( `<option value=''>Loading please wait</option>` ).trigger('change.select2');

        $.ajax( url , {
            data: {
                vlanid:     dd_vlan.val(),
                protocol:   dd_protocol.val()
            },
            type: 'POST',
        })

        .done( function( data ) {
            let options = `<option value=''>Choose a Peer</option>
                        <option value='0'>All Peers</option>`;
            $.each( data.listCustomers, function( index, value ) {
                let custName = htmlEntities(value['name']);
                options += `<option value="${value['id']}">${custName}</option>\n`;
            });
            dd_peer.html( options );

        })
        .fail( function() {
            let options = "<option value=\"\">ERROR</option>\n";
            dd_peer.html( options );
            alert( "Error running ajax query for " + url );
            throw new Error( "Error running ajax query for " + url );
        })
        .always( function() {
            dd_peer.trigger('change.select2');
            if( $(`#peer_id option[value='${selectedPeer}']`).length > 0 ){
                dd_peer.val( selectedPeer ).trigger( 'change.select2' );
            } else {
                prefixes.received = '*';
            }
            setReceivedPrefixes();
        });
    }

    /**
     * set data to the received prefixes depending on the peer and protocol
     */
    function setReceivedPrefixes() {
        // if the protocol is not set to 'all'
        // if we have a peer selected and it is not 'all peers'
        if( dd_protocol.val() !== '' && dd_peer.val() !== null && dd_peer.val() !== '0' && dd_peer.val() !== ''  ) {
            getPrefixes( dd_peer.val(), 'received' );
        } else {
            // otherwise create the prefix as input text and disable it
            $( '#area_received_prefix' ).html( `<input class="form-control action_prefixes" id="received_prefix" type="text" name="received_prefix" value="*">` )
            if( dd_peer.val() === '0' || dd_protocol.val() === '' ){
                $( '#received_prefix' ).attr( "disabled" , "disabled" )
            }
        }
    }

    /**
     * set data to the advertise prefixes depending on the peer and protocol
     */
    function setAdvertisePrefixes() {
        // if protocol is not 'all', get the prefixes
        if( dd_protocol.val() !== '' ) {
            getPrefixes( <?= $this->c->id ?>, 'advertised' );
        } else {
            // if protocol is 'all', create the prefix as input text and disable it
            $( '#area_advertised_prefix' ).html( `<input class="form-control action_prefixes" id="advertised_prefix" type="text" name="advertised_prefix" value="*">` )
            if( dd_protocol.val() === '' ){
                $( '#advertised_prefix' ).attr( "disabled" , "disabled" )
            }
        }
    }

    /**
     * get the prefixes for a dedicated customer and protocol via Ajax request
     * And populate the dedicated input
     *
     * @var int     custid          customer id
     * @var string  input_select    which prefix should we get ? (advertised/received)
     */
    function getPrefixes( custid, input_select ) {
        let url = "<?= route( 'irrdb-prefix@by-customer-and-protocol' )?>";
        $.ajax( url , {
            data: {
                custid:     custid,
                protocol:   dd_protocol.val()
            },
            type: 'POST'
        })
        .done( function( data ) {
            // data.prefixes = false when the customer->maxprefixes >= 2000
            // data.prefixes.length when we didn't get any result from the request
            // in those case create input text for the dedicated prefix input
            if( data.prefixes === false || data.prefixes.length === 0 ) {
                $( `#area_${input_select}_prefix` ).html( `<input class="form-control" id="${input_select}_prefix" type="text" name="${input_select}_prefix">` );
                $( `#${input_select}_prefix` ).val( prefixes[ input_select ] );
            } else {
                // create and populate the dedicated prefix dropdown
                let select = `<select class="chzn-select form-control" id="${input_select}_prefix" name="${input_select}_prefix">
                          <option value="" disabled="disabled">Choose ${input_select} prefix</option>
                          <option value="*" selected>*</option>`;

                $.each( data.prefixes, function( index, value ) {
                    select += `<option value="${htmlEntities(value['prefix'])}">${htmlEntities(value['prefix'])}</option>\n`;
                });

                select += `</select>`;
                $( `#area_${input_select}_prefix` ).html( select );

                // the chosen prefix may no longer be in the list
                if( prefixes[ input_select ] !== '*' && !data.prefixes.some( p => p.prefix === prefixes[ input_select ] ) ) {
                    $( `#${input_select}_prefix` ).append( new Option( prefixes[ input_select ] ) );
                }

                $( `#${input_select}_prefix` ).val( prefixes[ input_select ] ).select2({ width: '100%'});
            }
        })
        .fail( function() {
            alert( "Error running ajax query for " + url );
            throw new Error( "Error running ajax query for " + url );
        })
    }

    /**
     * Disable the prefixes inputs if the user select the value "both" as protocol
     *
     * @param value
     */
    function disablePrefixesInput( value ) {
        if( value === '' ) {
            $( '.action_prefixes' ).val( "" ).attr( "disabled" , "disabled" ).val( "*" );
        } else {
            $( '.action_prefixes' ).removeAttr( "disabled" );
            if( $( '.action_prefixes' ).val() === "" ){
                $( '.action_prefixes' ).val( "*" );
            }
        }
    }
</script>
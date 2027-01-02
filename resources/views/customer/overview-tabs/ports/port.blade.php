<div class="row col-sm-12">
    <div class="col-lg-6 col-md-12">
        <div class="d-flex">
            <h3 class="me-auto">
                Connection {{ $nbVi }}

                <small>
                    @php
                            $vlis       = $vi->vlanInterfaces;
                            $vli        = $vlis[ 0 ] ?? 0 /** @var $vli \IXP\Models\VlanInterface */;

                            $pis        = $vi->physicalInterfaces;
                            $countPis   = $pis->count();
                            $firstPi    = $pis[ 0 ] ?? 0 /** @var $firstPi \IXP\Models\PhysicalInterface */
                       ;
                    @endphp

                    @if( $vi->typePeering() && $countPis )
                        &nbsp;&nbsp;&nbsp;&nbsp;{{ $firstPi->switchPort->switcher->infrastructureModel->name }}
                    @elseif( $vi->typeFanout() )
                        &nbsp;&nbsp;&nbsp;&nbsp;Reseller Fanout
                        @if( $countPis && $related = $firstPi->relatedInterface() )
                            for <a href="{{ route( $isSuperUser ? "customer@overview" : "customer@detail" , [ 'cust' => $related->virtualInterface->custid ] ) }}">
                                {{ $related->virtualInterface->customer->abbreviatedName }}
                        </a>
                        @else
                            <em>(unassigned)</em>
                        @endif
                    @elseif( $vi->typeReseller() )
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Reseller Uplink
                    @endif

                    @if( $countPis > 1 )
                        @php
                            $isLAG = 1;
                        @endphp
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;LAG Port
                    @else
                        @include( 'customer/overview-tabs/ports/pi-status', [ 'pi' => $firstPi, 'vi' => $vi, 'isSuperUser' => $isSuperUser ] )
                        @php
                            $isLAG = 0;
                        @endphp
                    @endif
                </small>
            </h3>

            @if( $isSuperUser )
                <div class="btn-group my-auto">
                    <a class="btn btn-sm btn-white" href="{{ route( 'virtual-interface@edit', [ 'vi' => $vi->id ] ) }}" title="Edit">
                        <i class="fa fa-pencil"></i>
                    </a>
                </div>
            @endif
        </div>

        @if( $countPis > 0 )
            @php
                $countPi = 1;
            @endphp

            @foreach( $pis as $pi )
                <div class="row">
                    <div class="col-sm-12">
                        @if( $isLAG )
                            <h5>
                                Port {{ $countPi }} of {{ $countPis }} in LAG
                                @include( 'customer/overview-tabs/ports/pi-status', [ 'pi' => $pi, 'isSuperUser' => $isSuperUser ] )
                            </h5>
                        @endif
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-12">
                        <table class="table table-sm table-borderless table-striped table-connection">
                            <tr>
                                <td>
                                    <b>Switch:</b>
                                </td>
                                <td>
                                    {{ $pi->switchPort->switcher->name }}
                                </td>
                                <td>
                                    <b>Switch Port:</b>
                                </td>
                                <td>
                                    {{ $pi->switchPort->name }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Speed:</b>
                                </td>
                                <td>
                                    {{ ViewHelper::scaleSpeed( $pi->configuredSpeed() ) }}
                                    @if( $pi->isRateLimited() )
                                        <span class="badge text-bg-info" data-bs-toggle="tooltip" title="Rate Limited">RL</span>
                                    @endif
                                    @if( $pi->duplex !== 'full' )
                                        (HD)
                                    @endif
                                </td>
                                @if( $pi->switchPort->switcher->mauSupported )
                                    <td>
                                        <b>Media:</b>
                                    </td>
                                    <td>
                                        {{ $pi->switchPort->mauType }}
                                    </td>
                                @else
                                    <td>
                                        <b>Duplex:</b>
                                    </td>
                                    <td>
                                        {{ $pi->duplex }}
                                    </td>
                                @endif
                            </tr>

                            @if( $cabinet = $pi->switchPort->switcher->cabinet )
                                <tr>
                                    <td>
                                        <b>Location:</b>
                                    </td>
                                    <td>
                                        {{ $cabinet->location->name }}
                                    </td>
                                    <td>
                                        <b>
                                            Colo Cabinet ID:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $cabinet->name }}
                                    </td>
                                </tr>
                            @endif

                            @if( $ppp = $pi->switchPort->patchPanelPort )
                                <tr>
                                    <td>
                                        <b>XConnect Port:</b>
                                    </td>
                                    <td class="wrap">
                                        {{ $ppp->patchPanel->colo_reference }} -

                                        @if( $isSuperUser )
                                            <a href="{{ route( 'patch-panel-port@list-for-patch-panel' , [ "pp" => $ppp->patch_panel_id ] ) }}">
                                                {{ $ppp->name() }}
                                            </a>
                                        @else
                                            {{ $ppp->name() }}
                                        @endif
                                    </td>
                                    <td>
                                        <b>XConnect Status:</b>
                                    </td>
                                    <td>
                                        {{ $ppp->states() }}
                                        @if( $ppp->stateConnected() )
                                            {{ $ppp->connected_at }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
                @php
                    $countPi++;
                @endphp
            @endforeach
        @else
            <div class="col-lg-12 mb-4">
                <p>
                    No physical interfaces defined.
                    @if( $isSuperUser )
                        <a href="{{ route( "physical-interface@create", [ "vi" => $vi->id ] ) }}">
                          Create one...
                        </a>
                    @endif
                </p>
            </div>
        @endif

        @if( $vlis->isNotEmpty() )
            @foreach( $vlis as $vli )
                @php
                    $vlanid = $vli->vlanid;
                @endphp
                @if( $vli->vlan->private )
                    <div class="row">
                        <div class="col-sm-12">
                            @if( !isset( $pvlans ) )
                                @php
                                    $pvlans = $c->privateVlanDetails();
                                @endphp
                            @endif
                            <h4>
                                &nbsp;&nbsp;&nbsp;Private VLAN Service
                                <small>
                                    {{ config( "identity.orgname" ) }} Reference: #{{ $vli->vlanid }}
                                </small>
                            </h4>

                            <table class="table table-borderless">
                                <tr>
                                    <td>
                                        <b>Name</b>
                                    </td>
                                    <td>
                                        {{ $vli->vlan->name }}
                                    </td>
                                    <td>
                                        <b>Tag</b>
                                    </td>
                                    <td>
                                        {{ $vli->vlan->number }}
                                    </td>
                                    <td>
                                        <b>Other Members:</b>
                                    </td>
                                    <td>
                                        @if( count( $pvlans[ $vli->vlanid ][ 'members'] ) === 1 )
                                            <em>None - single member</em>
                                        @else
                                            @foreach( $pvlans[ $vli->vlanid ][ 'members'] as $m )
                                                {{ $m->abbreviatedName }} <br />
                                            @endforeach
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <br />
                @else
                    <div class="row">
                        <div class="col-sm-12">
                            <h4>
                                {{ $vli->vlan->name }}:
                            </h4>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-lg-12">
                            <table class="table table-sm table-borderless table-striped">
                                @if( $vli->ipv6enabled && $v6 = $vli->ipv6address )
                                    <tr>
                                        <td>
                                            <b>
                                                IPv6 Address:
                                            </b>
                                        </td>
                                        <td>
                                            <span class="font-monospace">
                                                {{ $v6->address }}@if( isset( $netInfo[ $vlanid ][ 6 ][ 'masklen' ] ) )/{{ $netInfo[ $vlanid ][ 6 ][ "masklen" ] }}@endif
                                            </span>
                                        </td>
                                        <td>
                                            <b>IPv6 RS/RC MD5:</b>
                                        </td>
                                        <td>
                                            @if( $vli->ipv6bgpmd5secret )
                                                <span class="font-monospace">
                                                    {{ $vli->ipv6bgpmd5secret }}
                                                </span>
                                            @else
                                                <em>(not configured)</em>
                                            @endif
                                        </td>
                                    </tr>
                                @endif

                                @if( $vli->ipv4enabled && $v4 = $vli->ipv4address )
                                    <tr>
                                        <td>
                                            <b>
                                                IPv4 Address:
                                            </b>
                                        </td>
                                        <td>
                                            <span class="font-monospace">
                                                {{ $v4->address }}@if( isset( $netInfo[ $vlanid ][ 4 ][ 'masklen' ] ) )/{{ $netInfo[ $vlanid ][ 4 ][ "masklen" ] }}@endif
                                            </span>
                                        </td>
                                        <td>
                                            <b>IPv4 RS/RC MD5:</b>
                                        </td>
                                        <td>
                                            @if( $vli->ipv4bgpmd5secret )
                                                <span class="font-monospace">
                                                    {{ $vli->ipv4bgpmd5secret }}
                                                </span>
                                            @else
                                                <em>(not configured)</em>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td>
                                        <b>
                                            Route Server Client:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $vli->rsclient ? "Yes" : "No" }}
                                    </td>
                                    <td>
                                        <b>
                                            MAC Address:
                                        </b>
                                    </td>
                                    <td>
                                        @foreach( $vli->layer2Addresses as $l2a )
                                            <span class="font-monospace">
                                                {{ $l2a->macFormatted( ':' ) }}
                                            </span><br />
                                        @endforeach
                                        @if( config( 'ixp_fe.layer2-addresses.customer_can_edit' ) )
                                            <a href="{{ route( $isSuperUser ? "layer2-address@forVlanInterface" : "layer2-address@forCustomerVlanInterface", [ "vli" => $vli->id ] ) }}">
                                              Edit
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                                @if( ViewHelper::as112UiActive() )
                                    <tr>
                                        <td>
                                            <b>
                                                AS112 Client:
                                            </b>
                                        </td>
                                        <td>
                                            {{ $vli->as112client ? "Yes" : "No" }}
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                @endif
            @endforeach
        @else
            @if( $vi->typePeering() )
                <div class="row">
                    <p>
                        No VLAN interfaces defined.
                    </p>
                </div>
            @endif
        @endif
    </div>

    <div class="col-lg-6 col-md-12">

    @foreach( $pis as $pi )

            @continue( !$pi->isGraphable() )

            <div class="card mb-4">
                <div class="card-header d-flex">
                    <div class="me-auto">
                        <h5>
                            Day Graph for {{ $pi->switchPort->switcher->name }} / {{ $pi->switchPort->name }}
                        </h5>
                    </div>

                    <div class="my-auto">
                        <a class="btn btn-white btn-sm" href="{{ route( "statistics@member-drilldown", [ 'type' => 'pi', 'typeid' => $pi->id ] ) }}">
                            <i class="fa fa-search"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    {!! $grapher->physint( $pi )->renderer()->boxLegacy() !!}
                </div>
            </div>
        @endforeach

        @if( $isLAG )
            @if( $vi->isGraphable() )
                <div class="card mb-4">
                    <div class="card-header d-flex">
                        <div class="me-auto">
                            <h5>
                                Aggregate Day Graph for LAG
                            </h5>
                        </div>
                        <div clas="my-auto">
                            <a class="btn btn-white btn-sm " href="{{ route( "statistics@member-drilldown", [ 'type' => 'vi', 'typeid' => $vi->id ] ) }}">
                                <i class="fa fa-search"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        {!! $grapher->virtint( $vi )->renderer()->boxLegacy() !!}
                    </div>
                </div>
            @endif
        @endif

    </div>
</div>
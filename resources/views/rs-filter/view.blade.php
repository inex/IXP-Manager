@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
    Route Server Filter / {{ $rsf->id }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" id="list-customer-rsf" href="{{ route ('rs-filter@list', [ "cust" => $rsf->customer_id ] ) }}" title="list">
            <span class="fa fa-list"></span>
        </a>

        @if( !Auth::getUser()->isCustUser() )
            <a class="btn btn-white" id="create-rsf" href="{{ route ('rs-filter@create', [ "cust" => $rsf->customer_id ] ) }}" title="create">
                <span class="fa fa-plus"></span>
            </a>
            <a class="btn btn-white" id="edit-rsf" href="{{ route ('rs-filter@edit' , [ 'rsf' => $rsf->id ] ) }}" title="edit">
                <span class="fa fa-pencil"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header tw:flex">
                    <div class="mr-auto">
                        Details
                    </div>
                    @if( $isSuperUser && !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\RouteServerFilter::class, 'logSubject') )
                        <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'RouteServerFilter' , 'model_id' => $rsf->id ] ) }}">
                            View logs
                        </a>
                    @endif
                </div>
                <div class="card-body row">
                    <div class="col-lg-6 col-md-12">
                        <table class="table_view_info">
                            <tr>
                                <td>
                                    <b>
                                        Peer:
                                    </b>
                                </td>
                                <td>
                                    @if( $isSuperUser )
                                        @if( $rsf->peer )
                                            <a href="{{ route( "customer@overview" , [ 'cust' => $rsf->peer_id ] ) }} ">
                                                {{ $rsf->peer->name }}
                                            </a>
                                        @else
                                            All Peers
                                        @endif
                                    @else
                                        @if( $rsf->peer )
                                            {{ $rsf->peer->name }}
                                        @else
                                            All Peers
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Customer:
                                    </b>
                                </td>
                                <td>
                                    @if( $isSuperUser )
                                        <a href="{{ route( "customer@overview" , [ 'cust' => $rsf->customer_id ] ) }} ">
                                            {{ $rsf->customer->name }}
                                        </a>
                                    @else
                                        {{ $rsf->customer->name }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        VLAN:
                                    </b>
                                </td>
                                <td>
                                    @if( $rsf->vlan )
                                        @if( $isSuperUser )
                                            <a href="{{ route( "vlan@view" , [ "id" => $rsf->vlan_id ] ) }} ">
                                                {{ $rsf->vlan->name }}
                                            </a>
                                        @else
                                            {{ $rsf->vlan->name }}
                                        @endif
                                    @else
                                        All LAN's
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Protocol:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->protocol() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Received Prefix:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->received_prefix ?? '*' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Advertised Prefix:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->advertised_prefix ?? '*' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Created:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->created_at }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Updated:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->updated_at }}
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-lg-6 col-md-12">
                        <table class="table_view_info">
                            <tr>
                                <td>
                                    <b>
                                        Action Advertise:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->actionAdvertise() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Action Receive:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->actionReceive() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Enable:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->enabled ? "Yes" : "No" }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Order By:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->order_by }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Live:
                                    </b>
                                </td>
                                <td>
                                    {{ $rsf->live }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
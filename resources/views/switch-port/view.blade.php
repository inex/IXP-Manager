@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ $feParams->pagetitle }}
    /
    View {{ $feParams->titleSingular }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a id="e2f-list-a" class="btn btn-white" href="{{ route($feParams->route_prefix.'@list') }}">
            <span class="fa fa-table-list"></span>
        </a>
        @if( !isset( $feParams->readonly ) || !$feParams->readonly )
            <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $data[ 'item' ][ 'id' ] ]) }}">
                <span class="fa fa-pencil"></span>
            </a>
            <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create') }}">
                <span class="fa fa-plus"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )

    @if( $data[ 'view' ]['viewPreamble'] )
        @include( $data[ 'view' ]['viewPreamble'] )
    @endif

    <div class="card">
        <div class="card-header">
            <b>Details for switch port: {{ $data[ 'item' ]['switchname'] }} :: {{ $data[ 'item' ]['name'] }}</b>
            (DB ID: {{ $data[ 'item' ]['id'] }})
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-lg-6 col-md-12">
                    <table class="table_view_info">
                        <tbody>
                            <tr>
                                <td>
                                    <b>DB ID</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ]['id'] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Name</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ]['name'] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Switch</b>
                                </td>
                                <td>
                                    <a href="{{ route( 'switch@view', [ 'id' => $data[ 'item' ]['switchid'] ] ) }}">
                                        {{ $data[ 'item' ]['switchname'] }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Type</b>
                                </td>
                                <td>
                                    {{ \IXP\Models\SwitchPort::$TYPES[ $data[ 'item' ][ 'type' ] ] }}
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <b>Active</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'active' ] ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU Type</b>
                                </td>
                                <td>
                                    {!! e( $data[ 'item' ][ 'mauType' ] ) ?? '(not supported / unknown)' !!}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU State</b>
                                </td>
                                <td>
                                    {!! e( $data[ 'item' ][ 'mauState' ] ) ?? '(not supported / unknown)' !!}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU Availability</b>
                                </td>
                                <td>
                                    {!! e( $data[ 'item' ][ 'mauAvailability' ] ) ?? '(not supported / unknown)' !!}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU Jacktype</b>
                                </td>
                                <td>
                                    {!! e( $data[ 'item' ][ 'mauJacktype' ] ) ?? '(not supported / unknown)' !!}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU Autoneg Supported?</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'mauAutoNegSupported' ] === null ? '(not supported / unknown)' : ( $data[ 'item' ][ 'mauAutoNegSupported' ] ? 'Yes' : 'No' ) }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MAU Authneg Admin State</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'mauAutoNegAdminState' ] === null ? '(not supported / unknown)' : ( $data[ 'item' ][ 'mauAutoNegAdminState' ] ? 'Enabled' : 'No' ) }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Created:
                                    </b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'created_at' ] ? \Carbon\Carbon::create( $data[ 'item' ][ 'created_at' ] ) : '' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        Updated:
                                    </b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'updated_at' ] ? \Carbon\Carbon::create( $data[ 'item' ][ 'updated_at' ] ) : '' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="col-lg-6 col-md-12">
                    <table class="table_view_info">
                        <tbody>
                            <tr>
                                <td>
                                    <b>ifIndex</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifIndex' ] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ifName</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifName' ] }}
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <b>ifAlias</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifAlias' ] }}
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <b>ifHighSpeed</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifHighSpeed' ] }}
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <b>iMtu</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifMtu' ] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ifPhysAddress</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifPhysAddress' ] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ifAdminStatus</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifAdminStatus' ] === null ? '(not supported / unknown)' : \OSS_SNMP\MIBS\Iface::$IF_ADMIN_STATES[ $data[ 'item' ][ 'ifAdminStatus' ] ] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ifOperStatus</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifOperStatus' ] === null ? '(not supported / unknown)' : \OSS_SNMP\MIBS\Iface::$IF_OPER_STATES[ $data[ 'item' ][ 'ifOperStatus' ] ] }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ifLastChange</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'ifLastChange' ] ? \Carbon\Carbon::createFromTimestamp( $data[ 'item' ][ 'ifLastChange' ] )->format( 'Y-m-d H:m:s' ) : 'Never' }} <sup>*</sup>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>lastSnmpPoll</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'lastSnmpPoll' ] ?? '(not yet polled)' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>lagIfIndex</b>
                                </td>
                                <td>
                                    {{ $data[ 'item' ][ 'lagIfIndex' ] }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p>
                        <em><sup>*</sup> as of last switch poll</em>
                    </p>
                </div>
            </div>

            <div class="alert alert-info mt-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="mr-4 text-center">
                        <i class="fa fa-question-circle fa-2x"></i>
                    </div>
                    <div>
                        @if( $data[ 'item' ][ 'cid' ] )
                            <b>
                                This port is in use by
                                <a href="{{ route( 'customer@overview', [ 'cust' => $data[ 'item' ][ 'cid' ] ] ) }}">
                                    {{ $data[ 'item' ][ 'cname' ] }}</a>.
                            </b>
                        @else
                            <b>
                                This port is not currently in use by an IXP customer.
                            </b>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if( $data[ 'view' ]['viewPostamble'] )
        @include( $data[ 'view' ]['viewPostamble'] )
    @endif

@endsection

@section( 'scripts' )
    @if( $data[ 'view' ][ 'viewScript' ] )
        @include( $data[ 'view' ][ 'viewScript' ] )
    @endif
@endsection
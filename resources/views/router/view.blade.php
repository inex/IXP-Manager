@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Routers / {{ $rt->name }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/routers/">
            Documentation
        </a>
        <a class="btn btn-white" href="{{ route('router@list' ) }}" title="list">
            <span class="fa fa-table-list"></span>
        </a>
        <a class="btn btn-white" href="{{ route ('router@create' ) }}" title="add">
            <span class="fa fa-plus"></span>
        </a>
        <a class="btn btn-white" href="{{ route ('router@edit' , [ 'router' => $rt->id ] ) }}" title="edit">
            <span class="fa fa-pencil"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header tw:flex">
                    <div class="me-auto">
                        Details
                    </div>
                    @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\Router::class, 'logSubject') )
                        <a class="btn-white btn btn-sm" href="{{ route( 'log@list', [ 'model' => 'Router' , 'model_id' => $rt->id ] ) }}">
                            View logs
                        </a>
                    @endif
                </div>
                <div class="card-body row">
                    <div class="col-lg-6 col-md-12">
                        <table class="table_view_info">
                            <tr>
                                <td>
                                    <b>Handle:</b>
                                </td>
                                <td>
                                    {{ $rt->handle }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>VLAN:</b>
                                </td>
                                <td>
                                    <a href="{{ route( "vlan@view" , [ "id" => $rt->vlan_id ] ) }} ">
                                        {{ $rt->vlan->name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Protocol:</b>
                                </td>
                                <td>
                                    {{ $rt->protocol() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Type:</b>
                                </td>
                                <td>
                                    {{ $rt->type() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Name:</b>
                                </td>
                                <td>
                                    {{ $rt->name }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ShortName:</b>
                                </td>
                                <td>
                                    {{ $rt->shortname }}

                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Router ID:</b>
                                </td>
                                <td>
                                    {{ $rt->router_id }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Peering IP:</b>
                                </td>
                                <td>
                                    {{ $rt->peering_ip }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>ASN:</b>
                                </td>
                                <td>
                                    {{ $rt->asn }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Configuration Last Updated:</b>
                                </td>
                                <td>
                                    {{ $rt->last_updated ?: '(unknown)' }}
                                    @if( $rt->last_updated && $rt->lastUpdatedGreaterThanSeconds( 86400 ) )
                                        <span class="badge text-bg-danger">
                                            <i class="fa fa-exclamation-triangle" title="Last updated more than 1 day ago"></i>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Created:</b>
                                </td>
                                <td>
                                    {{ $rt->created_at }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Updated:</b>
                                </td>
                                <td>
                                    {{ $rt->updated_at }}
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-lg-6 col-md-12">
                        <table class="table_view_info">
                            <tr>
                                <td>
                                    <b>Software:</b>
                                </td>
                                <td>
                                    {{ $rt->software() }} {{ $rt->software_version }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Operating System:</b>
                                </td>
                                <td>
                                    {{ $rt->operating_system }} {{ $rt->operating_system_version }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>MGMT Host:</b>
                                </td>
                                <td>
                                    {{ $rt->mgmt_host }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>API Type:</b>
                                </td>
                                <td>
                                    {{ $rt->resolveApiType() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>
                                        API:
                                    </b>
                                </td>
                                <td>
                                    <a href="{{ $rt->api }}">
                                        {{ $rt->api }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>LG Access:</b>
                                </td>
                                <td>
                                    {{ $rt->lgAccess() }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Quarantine:</b>
                                </td>
                                <td>
                                    {{ $rt->quarantine ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>BGP LC:</b>
                                </td>
                                <td>
                                    {{ $rt->bgp_lc ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>RPKI:</b>
                                </td>
                                <td>
                                    {{ $rt->rpki ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>RFC1997 Pass Through:</b>
                                </td>
                                <td>
                                    {{ $rt->rfc1997_passthru ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Skip MD5:</b>
                                </td>
                                <td>
                                    {{ $rt->skip_md5 ? 'Yes' : 'No' }}
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <b>Template:</b>
                                </td>
                                <td>
                                    <code> {{ $rt->template }} </code>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
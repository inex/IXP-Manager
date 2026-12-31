@use( 'IXP\Models\IrrdbUpdateLog' )
<div class="d-flex row">
    <div class="col-sm-12">
        @if( $aggregateGraph )
            <div class="card mb-4">
                <div class="card-header d-flex">
                    <div class="me-auto">
                        <h3>
                            Aggregate Traffic Statistics
                        </h3>
                    </div>
                    <div class="my-auto">
                        <a class="btn btn-sm btn-white" href="{{ route( "statistics@member", [ 'cust' => $c->id ] ) }}">
                            <i class="fa fa-search-plus"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body" style="max-width: 700px;">
                    {!! $aggregateGraph->renderer()->boxLegacy() !!}
                </div>
            </div>
        @endif

        <div class="row tw:p-4 m-1 tw:shadow-md tw:border-1 tw:border-grey-light tw:rounded-sm">
            <div class="col-lg-6">
            <table class="table table-borderless table-sm">
                <tbody>
                    <tr>
                        <td>
                            <b>Abbreviated Name</b>
                        </td>
                        <td>
                            {{ $c->abbreviatedName }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Corporate Site</b>
                        </td>
                        <td>
                            <a target="_blank" href="{!! ViewHelper::attr( $c->corpwww ) !!}">
                                {{ $c->corpwww }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Status</b>
                        </td>
                        <td>
                            {{ $c->status() }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Type</b>
                        </td>
                        <td>
                            {{ $c->type() }}
                        </td>
                    </tr>
                    @if( !$c->typeAssociate() )
                        <tr>
                            <td>
                                <b>Peering Policy</b>
                            </td>
                            <td>
                                {{ $c->peeringpolicy }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>PeeringDB</b>
                            </td>
                            <td>
                                @if( $c->in_peeringdb )
                                    <a href="https://www.peeringdb.com/asn/{{ $c->autsys }}" target="_blank">
                                      Yes &raquo;
                                    </a>
                                @else
                                    No
                                @endif

                                @if( config( 'auth.peeringdb.enabled' ) && !$c->peeringdb_oauth )
                                    <span class="badge text-bg-warning">
                                        <i class="fa fa-exclamation-circle"></i> OAuth Disabled
                                    </span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>IRRDB</b>
                            </td>
                            <td>
                                @if( $c->irrdbFiltered() && $irrdb = $c->irrdbConfig )
                                    {{ $irrdb->source }}
                                    @if( $c->routeServerClient() && $c->irrdbFiltered() )
                                        (<a href="{{ route( "irrdb@list", [ "cust" => $c->id, "type" => 'prefix', "protocol" => $c->isIPvXEnabled( 4) ? 4 : 6 ] ) }}">entries</a>)

                                        <a type="button" class="tw:ml-2 tw:rounded tw:bg-white tw:px-2 tw:py-1 tw:text-xs tw:font-semibold tw:text-gray-900 tw:shadow-sm tw:ring-1 tw:ring-inset tw:ring-gray-300 tw:hover:bg-gray-50"
                                            href="{{ route( 'diagnostics@irrdb', $c ) }}"
                                        >
                                            <i class="fa fa-wrench" aria-hidden="true"></i>
                                        </a>

                                        <br>

                                        @php
                                            $lastUpdatedWarn = false;
                                            if( $lastUpdated = IrrdbUpdateLog::lastUpdatedMax($c) ) {
                                                if( $lastUpdated->isBefore( now()->subDay() ) ) {
                                                    $lastUpdatedWarn = true;
                                                }
                                                $lastUpdated = $lastUpdated->format('Y-m-d H:i');
                                            } else {
                                                $lastUpdatedWarn = true;
                                                $lastUpdated = 'NEVER';
                                            }
                                        @endphp
                                        Last updated:
                                            {!! $lastUpdatedWarn ? '<span class="tw:inline-flex tw:items-center tw:rounded-md tw:ml-2  tw:px-2 tw:py-1 tw:text-xs tw:font-medium tw:bg-yellow-50 -text-yellow-800 tw:ring-yellow-600/20">' : '' !!}
                                            {{ $lastUpdated }}
                                            {!! $lastUpdatedWarn ? '</span>' : '' !!}
                                    @endif
                                @else
                                    <em>(no IRRDB filtering)</em>
                                @endif
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td>
                            @if( !$c->typeAssociate() )
                                <b>NOC Details</b>
                            @endif
                        </td>
                        <td>
                            @if( !$c->typeAssociate() )
                                @if( $c->nochours )   {{ $c->nochours }} <br />    @endif
                                @if( $c->nocemail )   <a href="mailto:{!! ViewHelper::attr( $c->nocemail ) !!}"> {{ $c->nocemail }} </a><br />@endif
                                @if( $c->nocwww )   <a href="{!! ViewHelper::attr( $c->nocwww ) !!}"> {{ $c->nocwww }} </a><br />@endif
                                @if( $c->nocphone )   {{ $c->nocphone }} <br />    @endif
                                @if( $c->noc24hphone )   {{ $c->noc24hphone }} (24h) @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Created</b>
                        </td>
                        <td>
                            {{ strpos( $c->created_at, '-0' ) !== 0 ? $c->created_at : '' }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Updated</b>
                        </td>
                        <td>
                            {{ $c->updated_at }}
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>

            <div class="col-lg-6">
            <table class="table table-borderless table-sm">
                <tbody>
                    <tr>
                        <td colspan="2">
                            @if( !$c->typeAssociate() )
                                <span class="badge text-bg-{{ $rsclient ? 'success' : 'danger' }}">
                                    RS Client
                                </span>
                                @if( $as112UiActive )
                                    &nbsp;&nbsp;&nbsp;
                                    <span class="badge text-bg-{{ $as112client ? 'success' : 'danger' }}">
                                        AS112
                                    </span>
                                @endif
                            @endif
                        </td>
                    </tr>
                    @if( $rsclient && !config( 'ixp_fe.frontend.disabled.rs-filters') )
                        <tr>
                            <td>
                                <b>Route Server Filters</b>
                            </td>
                            <td>
                                <a href="{{ route( 'rs-filter@list', [ 'cust' => $c ] ) }}">
                                    {{ $c->routeServerFiltersInProduction()->count() }}
                                </a>
                                @if( $c->routeServerFiltersInProduction()->count() )
                                    <span class="ms-4 badge text-bg-info">
                                        Active Filters
                                    </span>
                                @endif

                            </td>
                            @endif
                        </tr>
                    <tr>
                        @if( $c->typeAssociate() )
                            <td colspan="2"></td>
                        @else
                            <td>
                                <b>Peering Email</b>
                            </td>
                            <td>
                                @if( $c->peeringemail )
                                    <a href="mailto:{{ $c->peeringemail }}" >
                                        {{ $c->peeringemail }}
                                    </a>
                                @endif
                            </td>
                        @endif
                    </tr>
                    <tr>
                        <td>
                            <b>Joined</b>
                        </td>
                        <td>
                            {{ \Carbon\Carbon::parse( $c->datejoin )->format( 'Y-m-d' ) }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>Left</b>
                        </td>
                        <td>
                            @if( $c->hasLeft() )
                                {{ \Carbon\Carbon::parse( $c->dateleave )->format( 'Y-m-d' ) }}
                            @endif
                        </td>
                    </tr>
                    @if( !$c->typeAssociate() )
                        <tr>
                            <td>
                                <b>ASN</b>
                            </td>
                            <td>
                                {!! ViewHelper::asNumber( $c->autsys ) !!}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>IPv4 AS-SET</b>
                            </td>
                            <td>
                                {{ $c->peeringmacro }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>IPv6 AS-SET</b>
                            </td>
                            <td>
                                {{ $c->peeringmacrov6 }}
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td>
                            <b>IPv4 Max Prefixes</b>
                        </td>
                        <td>
                            @php
                                $arrayVal = [];
                            @endphp
                            @foreach( $c->virtualInterfaces as $vi )
                                @foreach( $vi->vlanInterfaces as $vli )
                                    @if( $vli->ipv4maxbgpprefix !== null && $vli->ipv4maxbgpprefix )
                                        @php
                                            $arrayVal[] = (int)$vli->ipv4maxbgpprefix;
                                        @endphp
                                    @endif
                                @endforeach
                            @endforeach

                            @if( $c->maxprefixes || count( $arrayVal ) )
                                {{ $c->maxprefixes }}
                                @if( count( $arrayVal ) )
                                    <span class="badge text-bg-secondary" data-bs-toggle="tooltip" data-bs-placement="top"
                                          title="Global max of {!! ViewHelper::attr( $c->maxprefixes ) !!} is overridden on {{ count( $arrayVal ) }} VLAN(s)"
                                    >
                                            ({{ implode( ', ', $arrayVal ) }})
                                    </span>
                                @endif
                            @else
                                <span class="badge text-bg-warning" data-bs-toggle="tooltip" data-bs-placement="top"
                                      title="No max prefixes configured on customer or VLAN interface, default value imposed."
                                >
                                            {{ config( 'ixp.default_maxprefixes.v4' ) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <b>IPv6 Max Prefixes</b>
                        </td>
                        <td>
                            @php
                                $arrayVal = [];
                            @endphp
                            @foreach( $c->virtualInterfaces as $vi )
                                @foreach( $vi->vlanInterfaces as $vli )
                                    @if( $vli->ipv6maxbgpprefix !== null && $vli->ipv6maxbgpprefix )
                                        @php
                                            $arrayVal[] = (int)$vli->ipv6maxbgpprefix;
                                        @endphp
                                    @endif
                                @endforeach
                            @endforeach

                            @if( $c->maxprefixes || count( $arrayVal ) )
                                {{ $c->maxprefixesv6 }}
                                @if( count( $arrayVal ) )
                                    <span class="badge text-bg-secondary" data-bs-toggle="tooltip" data-bs-placement="top"
                                          title="Global max of {!! ViewHelper::attr( $c->maxprefixesv6 ) !!} is overridden on {{ count( $arrayVal ) }} VLAN(s)"
                                    >
                                            ({{ implode( ', ', $arrayVal ) }})
                                    </span>
                                @endif
                            @else
                                <span class="badge text-bg-warning" data-bs-toggle="tooltip" data-bs-placement="top"
                                      title="No max prefixes configured on customer or VLAN interface, default value imposed."
                                >
                                            {{ config( 'ixp.default_maxprefixes.v6' ) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
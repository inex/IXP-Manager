@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Peering Matrix
    <small>{{ $vlans[ $vl ][ 'name' ] }}</small>
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <div class="btn-group btn-group-sm" id="peer-btn-group">
            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <span id="peer-dd-text">All Peerings</span>
            </button>
            <div id="ul-dd-peer" class="dropdown-menu dropdown-menu-end">
                <a id="peer-filter-all" href="#" class="dropdown-item active" >
                    All Peerings
                </a>
                <div class="dropdown-divider"></div>
                <a id="peer-filter-bi" href="#" class="dropdown-item" >
                    Bilateral Peerings
                </a>
                <a id="peer-filter-rs" href="#" class="dropdown-item" >
                    Route Server Peerings
                </a>
            </div>
        </div>
        @if( count( $vlans ) > 1 )
            <div class="btn-group btn-group-sm">
                <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    {!! $vl ? 'Vlan: ' . e( $vlans[ $vl ][ 'name' ] ) : "Limit to Vlan..." !!}
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    @foreach( $vlans as $option )
                        <a class="dropdown-item {{ $vl === $option[ 'id' ] ? "active" : "" }}" href="{{ route( "peering-matrix@index", [ 'vlan' => $option['id'] ] ) }}">
                            {{ $option[ 'name' ] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="btn-group btn-group btn-group-sm">
            <button class="btn btn-white btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $protos[ $proto ] }}
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                @foreach( $protos as $id => $name )
                    <a class="dropdown-item {{ $proto == $id ? "active" : "" }}" href="{{ route( "peering-matrix@index", [ 'proto' => $id ] ) }}">
                        {{ $name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group btn-group-sm">
            <button id="btn-zoom-out" class="btn btn-white btn-sm btn-zoom">
                <i class="fa fa-search-minus"></i>
            </button>
            <button id="btn-zoom-in"  class="btn btn-white btn-sm btn-zoom">
                <i class="fa fa-search-plus"></i>
            </button>
        </div>
    </div>
@endsection

@section( 'content' )
    <div class="col-lg-12">
        <table id="table-pm" class="pm-table">
            <colgroup id="cg-name"></colgroup>
            <colgroup id="cg-asn"></colgroup>
            @foreach( $custs as $x_as => $peers )
                <colgroup id="cg-as-{{ $x_as }}"></colgroup>
            @endforeach

            <thead>
                <tr>
                    <th id="th-name" class="name zoom2"></th>
                    <th id="th-asn" class="asn zoom2"></th>

                    @foreach( $custs as $x_as => $peers )
                        @continue( !$peers['activepeeringmatrix'] )

                        <th id="th-as-{{ $x_as }}" class="zoom2 asn th-as" data-id="{{ $x_as }}">
                            @php
                                $asn = sprintf( $asnStringFormat, $x_as );
                            @endphp
                            @php
                                $len = strlen( $asn );
                            @endphp
                            @for( $pos = 0; $pos <= $len; $pos++ )
                                {{ \Illuminate\Support\Str::limit( $asn ,1 ,'' ) }}
                                @if( $pos < $len )
                                    <br />
                                @endif
                                @php
                                    $asn = substr( $asn, 1 );
                                @endphp
                            @endfor
                        </th>
                    @endforeach
                </tr>
            </thead>

            <tbody id="tbody-pm" class="zoom2 ">
                @php
                    $outer = $rspeer = $bilat = 0;
                @endphp
                    @foreach( $custs as $x_as => $x )
                        @continue( !$x['activepeeringmatrix'] )

                    <tr id="tr-name-{{ $x_as }}">
                        <td id="td-name-{{ $x_as }}" class="name zoom2">
                            {!! str_replace( '' , '&nbsp;' , e( $x[ 'name' ] ) ) !!}
                        </td>

                        <td id="td-asn-{{ $x_as }}" class="asn zoom2">
                            {{ $x[ 'autsys' ] }}
                        </td>

                        @php
                            $inner = 0;
                        @endphp

                        @foreach( $custs as $y_as => $y )
                            @continue( !$y['activepeeringmatrix'] )

                            <td id="td-{{ $x_as }}-{{ $y_as }}" class="col-yasn-{{ $y_as }} peering

                                @if( $y[ 'autsys' ] != $x[ 'autsys' ] )

                                    @if( isset( $sessions[ $x_as ][ 'peers' ][ $y_as ] ) && $x[ 'rsclient'] && $y[ 'rsclient' ] )

                                         peered bilateral-rs
                                            @php
                                                $bilat++;
                                            @endphp
                                            @php
                                                $rspeer++;
                                            @endphp

                                    @elseif( isset( $sessions[ $x_as ][ 'peers' ][ $y_as ] ) )

                                         peered bilateral-only
                                            @php
                                                $bilat++;
                                            @endphp

                                    @elseif( $x[ 'rsclient' ] && $y[ 'rsclient' ] )

                                         peered rs-only
                                            @php
                                                $rspeer++;
                                            @endphp

                                    @else

                                        not-peered

                                    @endif

                                @endif

                                zoom2">

                            </td>

                            @php
                                $inner = $inner ++;
                            @endphp

                            @if( $outer === count( $custs ) && $inner === count( $custs ) )

                                <td></td>

                            @endif

                        @endforeach

                    </tr>

                    @php
                        $outer = $outer ++;
                    @endphp

                @endforeach

                @php
                    $bilat /= 2;
                @endphp
                @php
                    $rspeer /= 2;
                @endphp
            </tbody>
        </table>

        <div class="alert alert-info mt-4" role="alert">
            <div class="d-flex align-items-center">
                <div class="text-center">
                    <i class="fa fa-question-circle fa-2x"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <ul>
                        <li>
                            bilat: {{ $bilat }}, multilat: {{ $rspeer }}
                        </li>
                        <li>
                            Clicking the AS number in the table header will isolate that column. Clicking individual
                            cells in the body will freeze the dynamic highlighting.
                        </li>
                        <li>
                            Where a {{ config( "identity.orgname" ) }} member is not listed on this peering matrix, it is because they are
                            currently not actively peering at {{ config( "identity.orgname" ) }}, or because they have opted out of presenting
                            their peering information in this database.
                        </li>
                        <li>
                            This peering matrix is based on sflow traffic accounting data from the {{ config( "identity.orgname" ) }} peering
                            LANs and route server BGP peerings.
                        </li>
                        <li>
                            This peering matrix only detects if there is bidirectional TCP flow between routers at
                            {{ config( "identity.orgname" ) }}. It cannot detect whether there are actually prefixes swapped between routers.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'peering-matrix/index' ] )
@endsection
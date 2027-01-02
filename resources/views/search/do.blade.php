@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Search - {{ $type }} - {{ $search }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card bg-light">
                <div class="card-body">
                    <form class="form-inline" method="get" action="{{ route( 'search' ) }}">
                        <div class="input-group">
                            <input type="text" class="form-control" aria-label="Search" placeholder="Search for..." name="search" value="{{ $search }}">
                            <div class="input-group-append">
                                <button class="btn btn-white" type="submit">Search</button>
                                <button class="btn btn-white" type="button" data-toggle="modal" data-target="#searchHelpModal">
                                    <span class="fa fa-question-circle"></span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if( count( $results ) )
                <div class="card mt-4">
                    <div class="card-header">
                        <h4>
                            {{ count( $results ) }} Result(s)
                            @php
                                switch( $type ) {
                                    case 'asn':       echo ' - AS Number'; break;
                                    case 'asmacro':   echo ' - AS Macro'; break;
                                    case 'cust_wild': echo ' - Wildcard ' . e( config( 'ixp_fe.lang.customer.one' ) ) . ' Search'; break;
                                    case 'email':     echo ' - Email Address'; break;
                                    case 'ipv4':      echo ' - IPv4 Addresses'; break;
                                    case 'ipv6':      echo ' - IPv6 Addresses'; break;
                                    case 'mac':       echo ' - MAC Addresses'; break;
                                    case 'ppp-xc':    echo ' - Patch Panel Port Colo Circuit Reference'; break;
                                    case 'rsprefix':  echo ' - Route Server Prefix'; break;
                                    case 'username':  echo ' - Users from Username'; break;
                                }
                            @endphp
                        </h4>
                    </div>
                    <div class="card-body">
                        @if( $type === 'email' )
                            @include( 'search/users' )
                            @include( 'search/contacts' )
                        @elseif( $type === 'username' )
                            @include( 'search/users' )
                        @elseif( $type === 'rsprefix' )
                            @include( 'search/rsprefixes' )
                        @elseif( $type === 'ppp-xc' )
                            @include( 'search/ppps' )
                        @else
                            <div class="list-group">
                                @foreach( $results as $cust )
                                    <div class="list-group-item">
                                        <div>
                                            <b class="mr-2">
                                                <a style="font-size: x-large" href="{{ route( "customer@overview" , [ 'cust' => $cust->id ] ) }}">
                                                    {{ $cust->abbreviatedName }} - AS{{ $cust->autsys }}
                                                </a>
                                            </b>

                                            @include( 'customer/cust-type', [ 'cust' => $cust  ] )
                                        </div>

                                        @if( count( $interfaces ) )
                                            @if( $type === 'mac' )
                                                @include( 'search/additional/mac', [ 'cust' => $cust ,'interfaces' => $interfaces , 'type' => $type, 'search' => $search ] )
                                            @elseif( $type === 'ipv4' || $type === 'ipv6' )
                                                @include( 'search/additional/ip', [ 'cust' => $cust ,'interfaces' => $interfaces , 'type' => $type ] )
                                            @endif
                                        @endif

                                        <div class="btn-group flex-wrap">
                                            <a class="btn btn-white" href="{{ route( "customer@overview" , [ 'cust' => $cust->id ] ) }}">
                                                Overview
                                            </a>
                                            <a class="btn btn-white" href="{{ route( "customer@overview" , [ 'cust' => $cust->id , "tab" => "ports" ] ) }}">
                                                Ports
                                            </a>
                                            <a class="btn btn-white" href="{{ route( "statistics@member-drilldown" , [ "typeid" => $cust->id, "type" => "agg" ] ) }}">
                                                Statistics
                                            </a>
                                            <a class="btn btn-white" href="{{ route( 'statistics@p2p-table', [ 'custid' => $cust->id ] ) }}">
                                                P2P
                                            </a>
                                            <a class="btn btn-white" href="{{ route( "customer@overview" , [ 'cust' => $cust->id, "tab" => "users" ] ) }}">
                                                Users
                                            </a>
                                            <a class="btn btn-white" href="{{ route( "customer@overview" , [ 'cust' => $cust->id, "tab" => "contacts" ] ) }}">
                                                Contacts
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="alert alert-info mt-4" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-question-circle fa-2x"></i>
                        </div>
                        <div class="col-sm-12">
                            Sorry, we couldn't find any results matching with "{{ $search }}"
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $( '.table' ).dataTable( {
            stateSave: true,
            stateDuration : DATATABLE_STATE_DURATION,
            responsive: true,
            ordering: false,
            searching: false,
            paging:   false,
            info:   false,
        } ).show();
    </script>
@endsection

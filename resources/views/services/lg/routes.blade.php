@extends( 'services/lg/layout' )

@section( 'title' )
    <small>Routes for {{ ucwords( $source ) }} <code>{{ $name }}</code></small>
@endsection

@section( 'content' )
    @parent

    <div class="card mb-4">
        <div class="card-body">
            @if( $source ?? false )
                <b>Routes {!! $source === 'export to protocol' ? 'exported to protocol' : 'from ' . e( $source ) !!}: <code>{{ $name }}</code>.</b>
            @endif
            
            <b>Key:</b> <span class="badge text-bg-success">P</span>
            - Primary / active route.
            <span class="badge text-bg-warning">N</span>
            - Inactive route.
            <i class="fa fa-exclamation-triangle"></i>
            - Blocked / filtered route.
        </div>
    </div>

    <table class="table table-striped table-sm font-monospace"  style="font-size: 14px;" id="routes">
        <thead class="table-light">
            <tr>
                <th>
                    Network
                </th>
                <th>
                    Next Hop
                </th>
                <th></th>
                <th>
                    Metric&nbsp;
                </th>
                <th>
                    Communities?&nbsp;
                </th>
                <th>
                    AS Path
                </th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach( $content->routes as $r )
                @php
                    // any blocked routes?
                    $blocked = false;
                    if( isset( $r->bgp->large_communities ) ) {
                        foreach( $r->bgp->large_communities as $lc ) {
                            if( $lc[0] == $lg->router()->asn && $lc[1] == 1101 ) {
                                $blocked = true;
                                break;
                            }
                        }
                    }
                @endphp

                <tr>
                    <td>
                        @php
                            // need to split the ip/netmask so we don't urlencode() the '/' between them:
                            list( $ip, $mask ) = explode( '/', $r->network );
                        @endphp
                        <a href="{{ route('lg::network-route-table', [
                                'handle' => $lg->router()->handle,
                                'net' => $ip,
                                'mask' => $mask,
                                'table' => "master".((int)$lg->router()->software === \IXP\Models\Router::SOFTWARE_BIRD2 ? $lg->router()->protocol()[-1] : '')
                        ] ) }}"
                           data-bs-toggle="modal" data-bs-target="#route-modal">
                            {{ $r->network }}
                        </a>
                    </td>
                    <td>
                        {{ $r->gateway }}
                    </td>
                    <td>
                        @if( $r->primary )
                            <span class="badge text-bg-success">P</span>
                        @else
                            <span class="badge text-bg-warning">N</span>
                        @endif
                    </td>
                    <td>{{ $r->metric }}</td>
                    <td>
                        <span class="badge text-bg-secondary">
                            @if( isset( $r->bgp->communities ) )
                                {{ count( $r->bgp->communities ) }}
                            @else
                                0
                            @endif
                        </span>

                        @if( isset( $r->bgp->large_communities ) )
                            <span class="badge text-bg-secondary">LC:
                                {{ count( $r->bgp->large_communities ) }}
                            </span>

                            {!! !$blocked ? '' : '<i class="fa fa-exclamation-triangle"></i>' !!}
                        @endif
                    </td>
                    <td>
                        @if( isset( $r->bgp->as_path ) )
                            @foreach( $r->bgp->as_path as $asp )
                                {!! ViewHelper::asNumber( $asp, false ) !!}
                            @endforeach
                        @endif
                    </td>
                    <td>
                        {{-- Determine URL and the param used to indicate the name to lookup --}}
                        @if( $source === "export to protocol" || $source === "export" )
                            @php
                                $routeName = "lg::network-route-export";
                                $routeSource = "protocol";
                            @endphp
                        @else
                            @php
                                $routeName = "lg::network-route-" . $source;
                                $routeSource = $source;
                            @endphp
                        @endif
                        @php
                            [$net, $mask] = explode('/',$r->network);
                        @endphp
                        <a class="btn btn-white btn-sm" style="font-size: 14px;" data-bs-toggle="modal"
                            href="{{ route( $routeName, [ 'handle' => $lg->router()->handle, 'net' => $net, 'mask' => $mask, $routeSource => $name ] ) }}"
                            data-bs-target="#route-modal">Details</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="modal fade" id="route-modal" role="dialog">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
        </div>
      </div>
    </div>
@endsection

@section( 'scripts' )
    @parent
    <script type="module">
        $('#routes').removeClass( 'display' ).addClass( 'table' );

        $(document).ready(function() {
            $('#routes').DataTable({
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                paging: false,
                order: [[ 0, "asc" ]],
                language: {
                    emptyTable: "No routes found",
                },
                columnDefs: [
                    { type: 'ip-address', targets: 0 },
                    { type: 'ip-address', targets: 0 },
                    { type: 'int', targets: 0 },
                    { type: 'string', targets: 0 }
                ]
            });

            $('body').on('click', '[data-bs-toggle="modal"]', function() {
                $( $( this ).data( "target" )+' .modal-content').html( `
                    <div class="text-center">
                        <div class="spinner-border m-5" style="width: 5rem; height: 5rem;" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                ` );

                $( $( this ).data( "target" ) + ' .modal-content').load( $( this ).attr( 'href' ) );
            });
        });

    </script>

@endsection
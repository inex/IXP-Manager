@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }} / List
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a id="btn-filter-options" class="btn btn-white" href="{{ route( 'customer@list', [ 'current-only' => $showCurrentOnly ? '0' : '1' ] ) }}">
            {!! $showCurrentOnly ? ( "Show All " . e( ucfirst( config( 'ixp_fe.lang.customer.many' ) ) ) ) : ( "Show Current " . e( ucfirst( config( 'ixp_fe.lang.customer.many' ) ) ) ) !!}
        </a>

        <div class="btn-group btn-group-sm">
            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $state ? 'State: ' . \IXP\Models\Customer::$CUST_STATUS_TEXT[ $state ] : "Limit to state..." }}
            </button>
            <div class="dropdown-menu">
                <a class="dropdown-item  {{ $state ?: "active" }}" href="{{ route( 'customer@list', [ 'state' => 0 ] ) }}">
                    All States
                </a>

                <div class="dropdown-divider"></div>

                @foreach( \IXP\Models\Customer::$CUST_STATUS_TEXT as $optionState => $text )
                    <a class="dropdown-item {{ (int)$state !== $optionState ? "" : "active" }}" href="{{ route( 'customer@list', [ 'state' => $optionState ] ) }}">
                        {{ $text }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="btn-group btn-group-sm">
            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $type ? 'Type: ' . \IXP\Models\Customer::$CUST_TYPES_TEXT[ $type ] : "Limit to type..." }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item {{ $type ?: "active" }}" href="{{ route( 'customer@list', [ 'type' => 0 ] ) }}">
                    All Types
                </a>

                <div class="dropdown-divider"></div>
                @foreach( \IXP\Models\Customer::$CUST_TYPES_TEXT as $optionType => $text )
                    <a class="dropdown-item {{ (int)$type !== $optionType ?: "active" }}" href="{{ route( 'customer@list', [ 'type' => $optionType ] ) }}">
                        {{ $text }}
                    </a>
                @endforeach
            </ul>
        </div>

        <div class="btn-group btn-group-sm">
            <button class="btn btn-white btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {!! $tag ? 'Tag: ' . e( $tags[ $tag ][ 'display_as' ] ) : "Limit to tag..." !!}
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item {{ $tag ?: "active" }}" href="{{ route( 'customer@list', [ 'tag' => 0 ] ) }}">
                    All Tags
                </a>

                <div class="dropdown-divider"></div>
                @foreach( $tags as $optionTag )
                    <a class="dropdown-item {{ $tag !== $optionTag[ 'id' ] ?: "active" }}" href="{{ route( 'customer@list' , [ 'tag' => $optionTag[ 'id' ] ] ) }}">
                        {{ $optionTag[ 'display_as' ] }}
                    </a>
                @endforeach
            </ul>
        </div>

        @if( ViewHelper::resellerMode() )
            <div class="btn-group btn-group-sm">
                <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    {{ $resellerType ? 'Reseller Type: ' . $resellerTypes[ $resellerType ] : 'Limit to reseller type...' }}
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item {{ $resellerType ?: 'active' }}" href="{{ route( 'customer@list', [ 'reseller-type' => 'all' ] ) }}">
                        All
                    </a>

                    <div class="dropdown-divider"></div>

                    @foreach( $resellerTypes as $optionResellerType => $resellerTypeLabel )
                        <a class="dropdown-item {{ $resellerType === $optionResellerType ? 'active' : '' }}" href="{{ route( 'customer@list', [ 'reseller-type' => $optionResellerType ] ) }}">
                            {{ $resellerTypeLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <a class="btn btn-white" href="{{ route( 'customer@create' ) }}">
            <span class="fa fa-plus"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}
        <table id='customer-list' class="table collapse table-striped no-wrap responsive tw:shadow-md w-100" >
            <thead class="table-light">
                <tr>
                    <th>
                        Name
                    </th>
                    <th>
                        AS
                    </th>
                    <th>
                        Peering Policy
                    </th>
                    <th>
                        Resold
                    </th>
                    <th>
                        Type
                    </th>
                    <th>
                        Status
                    </th>
                    <th>
                        Joined
                    </th>
                    <th>
                        Action
                    </th>
                </tr>
            </thead>
            <tbody>
            @foreach( $custs as $c )
                                <tr>
                    <td>
                        <a href="{{ route( "customer@overview" , [ 'cust' => $c->id ] ) }}">
                            {{ $c->name }}
                        </a>
                    </td>
                    <td>
                        @if( $c->autsys )
                            <a href="#">
                                {!! ViewHelper::asNumber( $c->autsys ) !!}
                            </a>
                        @endif
                    </td>
                    <td>
                        {{ $c->peeringpolicy }}
                    </td>
                    <td>
                        {{ $c->reseller ? "Yes" : "No" }}
                    </td>
                    <td>
                        @include( 'customer/list-type',   [ 'cust' => $c ] )
                    </td>
                    <td>
                        @include( 'customer/list-status', [ 'cust' => $c ] )
                    </td>
                    <td>
                        {{ \Carbon\Carbon::parse( $c->datejoin )->format( 'Y-m-d' ) }}
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a class="btn btn-white" href="{{ route( "customer@overview" , [ 'cust' => $c->id ] ) }}" title="Overview">
                                <i class="fa fa-eye"></i>
                            </a>
                            <a class="btn btn-white" href="{{ route ( "customer@delete-recap", [ "cust" => $c->id ] ) }}" title="Delete">
                                <i class="fa fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
            <tbody>
        </table>
@endsection

@section( 'scripts' )
    <script type="module">
        $(document).ready( function() {
            $('#customer-list').dataTable( {
                responsive: true,
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                columnDefs: [
                    { responsivePriority: 1, targets: 0 },
                    { responsivePriority: 2, targets: -1 }
                ],
            } ).show();
        });
    </script>
@endsection
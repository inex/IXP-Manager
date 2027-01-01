@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Switches
    /
    Ports for {{ $s->name }} (via SNMP)
@endsection

@section( 'page-header-postamble' )
    @include( 'switch-port/page-header-preamble', [ "data" => [ "params" => [ "switch" => $s, "switches" => $switches ] ] , "feParams" => (object)[ "route_prefix" => "switch-port", "route_action" => "snmp-poll" ] ] )
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            @if( count( $ports ) )
                <div id="filter-row" class="ixp-filters">
                    <a class="ixp-filters-title" href="#">
                        With selected:
                    </a>
                            <form>
                                <div class="ixp-filter">
                                    <a href="#" class="btn btn-danger input-sp-action" id="poll-group-delete">
                                            Delete
                                        </a>
                                </div>
                                <div class="ixp-filter">
                                        <label for="shared-type">Set type:</label>
                                        <select id="shared-type" name="shared-type" class="form-select input-sp-action">
                                            <option value="" label="Choose a type">Choose a type</option>
                                            @foreach( \IXP\Models\SwitchPort::$TYPES as $idx => $name )
                                                <option value="{{ $idx }}" label="{{ $name }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                </div>
                                <div class="ixp-filter">
                                        <a href="#" class="btn btn-success input-sp-action" id="poll-group-active">
                                            Set Active
                                        </a>
                                </div>
                                <div class="ixp-filter">
                                        <a href="#" class="btn btn-warning input-sp-action" id="poll-group-inactive">
                                            Set Inactive
                                        </a>
                                </div>
                                <div id="loading" class="mb-3" style="margin-left: 10px"></div>
                            </form>
                </div>
            @endif

            <table id="list-port" class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>
                            <div class="d-flex">
                                <input type="checkbox" name="select-all" id="select-all" value="" />
                                <i id="checkbox-reverse" style="cursor: pointer" class="fa fa-retweet ms-2"></i>
                            </div>
                        </th>
                        <th>
                            Name
                        </th>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            Description
                        </th>
                        <th>
                            Alias
                        </th>
                        <th>
                            Active
                        </th>
                        <th>
                            Type
                        </th>
                        <th>
                            Status
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @if( count( $ports ) )
                        @foreach( $ports as $port )
                            <tr id="poll-tr-{{ $port[ "port" ]->id }}" class="poll-tr">
                                <td>
                                    <input type="checkbox" class="sp-checkbox" name="switch-port[{{ $port[ "port"]->id }}]" id="switch-port-{{ $port[ "port"]->id }}" value="{{ $port[ "port"]->id }}" />
                                </td>
                                <td>
                                    {{ $port[ "port"]->ifName }}
                                </td>
                                <td>
                                    @if( $port[ "port"]->physicalInterface()->exists() )
                                        @php
                                            $cust = $port[ "port"]->physicalInterface->virtualInterface->customer;
                                        @endphp
                                        <a href="{{ route( 'customer@overview', [ 'cust' => $cust->id , 'tab' => 'ports' ] ) }}">
                                            {{ $cust->shortname }}
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    {{ $port[ "port"]->name }}
                                </td>
                                <td>
                                    {{ $port[ "port"]->ifAlias }}
                                </td>
                                <td>
                                    {{ $port[ "port"]->active ? "Yes" : "No" }}
                                </td>
                                <td>
                                    <div style="float: left;">
                                        <select id="port-type-{{ $port[ "port"]->id }}" class="form-control">
                                            @foreach( \IXP\Models\SwitchPort::$TYPES as $idx => $name )

                                                <option value="{{ $idx }}" label="{{ $name }}" {!! $port[ "port"]->type === $idx ? "selected='selected'" : "" !!}>
                                                    {{ $name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div id="port-type-state-{{ $port[ "port"]->id }}" class="text-secondary ms-1 float-start" style="width: 25px; height: 25px"></div>
                                </td>

                                <td>
                                    @if( $port[ "bullet" ] ===  "new" )
                                        <span class="badge text-bg-success">New</span>
                                    @elseif( $port[ "bullet" ] ===  "db" )
                                        <span class="badge text-bg-danger">DB Only</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr align="center">
                            <td colspan="8">
                                <b>SNMP polling information failed or there are no Ethernet ports on this switch</b>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [
        'script' => 'switch-port/snmp-poll',
        'data'   => [
            'typeUrl'   => route( 'switch-port@set-type' ),
            'statusUrl' => route( 'switch-port@change-status' ),
            'deleteUrl' => route( 'switch-port@delete-snmp-poll' ),
        ],
    ] )
@endsection

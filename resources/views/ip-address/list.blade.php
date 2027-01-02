@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    IPv{{ $protocol }} Addresses
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        @if( count( $vlans ) )
            <a class="btn btn-white" href="{{ route ('ip-address@create', [ 'protocol' => $protocol ]) }}">
                <span class="fa fa-plus"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            @if( $vlans->isEmpty() )
                <div class="alert alert-info" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-info-circle fa-2x"></i>
                        </div>
                        <div class="col-sm-12">
                            <b>No VLAN exists and so you cannot add IP addresses yet.</b>
                            Start by <a href="{{ route('vlan@list') }}">adding a VLAN</a>.
                        </div>
                    </div>
                </div>
            @else
                <div class="card mb-4 bg-light">
                    <div class="card-body">
                        <div class="form-inline">
                            <div class="form-group row tw:pl-16">
                                <label for="vlan" class="col-sm-2 col-form-label">
                                    VLAN
                                </label>
                                <div class="col-sm-10">
                                    <select id="vlan" name="vlan" class="form-control tw:min-w-full">
                                        <option></option>
                                        @foreach( $vlans as $v )
                                            <option value="{{ $v->id }}" {{ $vlan && $v->id === $vlan->id ? 'selected' : '' }}>{{ $v->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            @if( $vlan )
                                <div class="btn-group btn-group-sm">
                                    <a class="btn btn-white" href="{{ route( 'ip-address@list', [ 'vlanid' => $vlan->id, 'protocol' => ( $protocol === 4 ? 6 : 4 ) ] ) }}">
                                        Switch to IPv{{ $protocol === 4 ? 6 : 4 }}
                                    </a>

                                    <a class="btn btn-white" href="{{ route ('ip-address@create', [ 'protocol' => $protocol, 'vlan' => $vlan->id  ]) }}">
                                        <span class="fa fa-plus"></span>
                                    </a>

                                    <a class="btn btn-danger" href="{{ route ('ip-address@delete-by-network', [ 'vlan' => $vlan->id ]) }}">
                                        <span class="fa fa-trash"></span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if( !count( $ips ) )
                @if( $vlan )
                    <p>
                        There are no IPv{{ $protocol }} addresses in this VLAN.
                        <a href="{{ route ('ip-address@create', [ 'protocol' => $protocol, 'vlan' => $vlan->id ] ) }}">Create some...</a>
                    </p>
                @endif
            @else
                <table id='ip-address-list' class="table collapse table-stripped" width="100%">
                    <thead class="thead-dark">
                        <tr>
                            <th>
                                IP Address
                            </th>
                            <th>
                                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                            </th>
                            <th>
                                Hostname
                            </th>
                            <th>
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $ips as $ip )
                            <tr>
                                <td data-order="{{ $ip[ 'aton' ] }}">
                                    {{ $ip[ 'address' ] }}
                                </td>
                                <td>
                                    {{ $ip[ 'customer' ] }}
                                </td>
                                <td>
                                    {{ $ip[ 'hostname' ] }}
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a class="btn btn-white {{ $ip[ 'viid' ] ?: 'disabled' }}" href="{{ $ip[ 'viid' ] ? route( 'virtual-interface@edit' , [ 'vi' => $ip[ 'viid' ] ] ) : '#' }}" title="See interface">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a class="btn btn-white delete-ip {{ !$ip[ 'vliid' ] ?: 'disabled' }}" href="{{ !$ip[ 'viid' ] ? route( "ip-address@delete" , [ 'id' => $ip[ 'id' ] ] ) : '#' }}" title="Delete">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    <tbody>
                </table>
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'ip-address/js/list' )
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    VLANs
    /
    Delete Free IP Addresses
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <div class="card">
                <div class="card-header">
                    <h3>Delete Free IP Addresses for VLAN: {{ $vlan->name }}</h3>
                </div>

                <div class="card-body row">
                    <div class="col-md-6">
                        {!! Former::open()->method( 'post' )
                            ->action( route( 'ip-address@delete-by-network', [ "vlan" => $vlan->id ] ) )
                            ->actionButtonsCustomClass( "grey-box")
                            ->customInputWidthClass( 'col-lg-8 col-sm-6' )
                            ->customLabelWidthClass( 'col-lg-4 col-sm-4' ) !!}

                        {!! Former::text( 'network' )
                            ->label("Network")
                            ->id( 'network' )
                            ->data_original( $network ? ViewHelper::attr( $network ) : false )
                            ->placeholder( '2a01:db8::/124 | 192.0.2.0/28' )
                            ->blockHelp( 'Enter a subnet is CIDR format.' ) !!}

                        {!! Former::actions(
                            Former::primary_submit( 'Find Free Addresses' )->class( "mb-2 mb-lg-0"),
                            Former::secondary_link( 'Cancel' )->href( route( 'ip-address@list', [ 'protocol' => 6, 'vlanid' => $vlan->id ] ) )->class( "mb-2 mb-lg-0")
                        )->class( "text-center" ) !!}

                        {!! Former::close() !!}
                    </div>

                    <div class="col-md-6 mt-4 mt-md-0">
                        <p>
                            This tool allows you to delete free (unused / unallocated) IP addresses in a given CIDR network.
                        </p>
                        <p>
                            Enter a network in the input box such as <code>2a01:db8::/124</code> or <code>192.0.2.0/28</code>.
                        </p>
                        <p>
                            Once you click <em>Find IP Addresses</em>, IXP Manager will find and show you the available IP addresses
                            that would be deleted. You will have the opportunity to confirm this action before it is processed.
                        </p>
                    </div>
                </div>
            </div>

            @if( count( $ips ) )
                <div class="card mt-4">
                    <div class="card-header">
                        <h3>List of Free IP Addresses To Be Deleted</h3>
                    </div>
                    <div class="card-body">
                        <table id='table-ip' class="table table-striped" width="100%">
                            <thead class="table-light">
                                <tr>
                                    <th>
                                        IP Addresses
                                    </th>
                                    <th></th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach( $ips->chunk( 3 ) as $row )
                                    <tr>
                                        @foreach( $row as $ip )
                                            <td>
                                                {{ $ip->address }}
                                            </td>
                                        @endforeach
                                        {!! str_repeat( '<td></td>', 3 - count( $row ) ) !!}
                                    </tr>
                                @endforeach
                            </tbody>

                        </table>

                        <div class="alert alert-danger mt-4" role="alert">
                            <div class="d-flex align-items-center">
                                <div class="text-center">
                                    <i class="fa fa-exclamation-triangle fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3 d-flex">
                                    <b class="me-auto my-auto">
                                        Delete all the IP addresses displayed above?
                                    </b>
                                    <a class="btn btn-danger me-4" id="delete" href="{{ route( 'ip-address@delete-by-network', [ 'vlan' => $vlan->id ] ) }}"
                                        data-ixp-confirm="Do you really want to delete these IP addresses?" data-ixp-title="Delete IP addresses" data-ixp-fields="{{ json_encode( [ 'network' => $network ?? '' ] ) }}">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'ip-address/delete-by-network' ] )
@endsection
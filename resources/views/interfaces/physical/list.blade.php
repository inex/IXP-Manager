@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Physical Interfaces / List
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <table id='table' class="collapse table table-striped w-100" data-ixp-list data-page-length="100">
                <thead class="table-light">
                    <tr>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            Facility
                        </th>
                        <th>
                            Switch
                        </th>
                        <th>
                            Port
                        </th>
                        <th>
                            Status
                        </th>
                        <th data-order-data="6">
                            Speed
                        </th>
                        <th data-visible="false" data-searchable="false">
                            Raw Speed
                        </th>
                        <th data-order-data="8">
                            Rate Limit
                        </th>
                        <th data-visible="false" data-searchable="false">
                            Raw Rate Limit
                        </th>
                        <th>
                            Auto-neg
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $pis as $pi )
                        <tr>
                            <td>
                                <a href="{{ route( "customer@overview" , [ 'cust' => $pi['custid'] ] ) }}">
                                    {{ $pi['customer'] }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route( 'facility@view', [ 'id' => $pi['locid'] ] ) }}">
                                    {{ $pi['location'] }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route( 'switch@view', [ "id" => $pi['switchid'] ] ) }}">
                                    {{ $pi['switch'] }}
                                </a>
                            </td>
                            <td>
                                {{ $pi['port'] }}
                            </td>
                            <td>
                                {{ \IXP\Models\PhysicalInterface::$STATES[ $pi[ 'status' ] ] ?? 'Unknown' }}
                            </td>
                            <td>
                                {{ ViewHelper::scaleBits( $pi['speed'] * 1000 * 1000, 0 ) }}
                            </td>
                            <td>
                                {{ $pi['speed'] ?? 0 }}
                            </td>
                            <td>
                                {{ $pi['rate_limit'] ? ViewHelper::scaleSpeed( $pi['rate_limit'] ) : '' }}
                            </td>
                            <td>
                                {{ $pi['rate_limit'] ?? 0 }}
                            </td>
                            <td>
                                {{ $pi['autoneg'] ? 'Yes' : 'No' }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-white" href="{{ route( 'physical-interface@view' , [ 'pi' => $pi['id'] ] ) }}" title="View">
                                        <i class="fa fa-eye"></i>
                                    </a>

                                    <a class="btn btn-white" href="{{ route( 'virtual-interface@edit' , [ 'vi' => $pi['vintid'] ] ) }}" title="Virtual Interface">
                                        <i class="fa fa-filter"></i>
                                    </a>

                                    <a class="btn btn-white" href="{{ route ( 'physical-interface@edit', [ 'pi' => $pi['id'] ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <a class="btn btn-white btn-delete" href="{{ route( 'physical-interface@delete', [ 'pi' => $pi[ 'id' ] ] ) }}" title="Delete"
                                        @include( 'interfaces/common/confirm-delete', [ 'name' => 'Physical Interface', 'type' => $pi[ 'type' ], 'related' => ViewHelper::resellerMode() && ( $pi[ 'ppid' ] || $pi[ 'fpid' ] ) ] )>
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                <tbody>
            </table>
        </div>
    </div>
@endsection
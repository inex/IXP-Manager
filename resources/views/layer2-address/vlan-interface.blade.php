@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    VLAN Interface / Configured MAC Address Management
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-sm">
        <a href="{{ route( 'virtual-interface@edit' , [ "vi" => $vli->virtualInterface->id ] ) }}" class="btn btn-sm btn-white">
            Virtual Interface Details
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <div class="card mb-4">
                <div class="card-header">
                    <h3>
                        Configured MAC Address Management
                        <small>for {{ $vli->virtualInterface->customer->name }}'s VLAN Interface:</small>
                    </h3>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-2">
                            VLAN
                        </dt>
                        <dd class="col-sm-9">
                            {{ $vli->vlan->name }}
                        </dd>
                        <dt class="col-sm-2">
                            IP Addresses
                        </dt>
                        <dd class="col-sm-9">
                            {{ $vli->ipv4Address ? $vli->ipv4Address->address . ( $vli->ipv6Address ? ' / ': '' ) : '' }}
                            {{ $vli->ipv6Address->address ?? '' }}
                        </dd>
                    </dl>
                </div>
            </div>

            <div id="message"></div>

            <div id="list-area">
                <table id='layer-2-interface-list' class="table table-striped w-100" data-ixp-list data-responsive="false">
                    <thead class="table-light">
                        <tr>
                            <th>
                                MAC Address
                            </th>
                            <th>
                                Created
                            </th>
                            <th>
                                Updated
                            </th>
                            <th>
                                Action <a class="btn btn-sm btn-white" href="#" id="add-l2a"><i class="fa fa-plus"></i></a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $vli->layer2Addresses as $l2a )
                            <tr>
                                <td>
                                    {{ $l2a->macFormatted( ':' ) }}
                                </td>
                                <td>
                                    {{ $l2a->created_at }}
                                </td>
                                <td>
                                    {{ $l2a->updated_at }}
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a class="btn btn-white btn-view-l2a" id="view-l2a-{{ $l2a->id }}" data-object-mac="{!! ViewHelper::attr( $l2a->mac ) !!}" href="#" title="View">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a class="btn btn-white" data-object-id="{{ $l2a->id }}" href="{{ route( 'l2-address@delete' , [ 'l2a' => $l2a->id, 'showFeMessage' => true  ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this MAC Address?" data-ixp-title="Delete MAC Address" data-ixp-background>
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include( 'layer2-address/modal-mac' )
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [
        'script' => 'layer2-address/vlan-interface',
        'data'   => [ 'url' => route( 'l2-address@create', [ 'showFeMessage' => true ] ), 'id' => $vli->id ],
    ] )
@endsection

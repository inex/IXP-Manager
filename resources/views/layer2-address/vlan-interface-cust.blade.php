@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    MAC Address Management
@endsection

@section( 'page-header-postamble' )
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}

            @if( config( 'ixp_fe.layer2-addresses.customer_can_edit') )
                @include( 'layer2-address/customer-edit-msg' )
            @endif

            @if( $vli->layer2Addresses()->count() >= config( 'ixp_fe.layer2-addresses.customer_params.max_addresses' ) )
               <div class="alert alert-warning" role="alert">
                <div class="d-flex align-items-center">
                 <div class="text-center">
                 <i class="fa fa-exclamation-circle fa-2x "></i>
                 </div>
                <div class="flex-grow-1 ms-3">
                 You have reached the maximum number of allowed MAC addresses for this port.
                 Delete a MAC address to enable adding new MAC addresses.
                </div>
               </div>
             </div>
            @endif

            <div id="list-area">
                <table id='layer-2-interface-list' class="table table-striped w-100" data-searching="false" data-paging="false" data-ordering="false" data-info="false" data-ixp-list data-responsive="false">
                    <thead class="table-light">
                        <tr>
                            <th style="vertical-align: middle;">
                                MAC Address
                            </th>
                            <th style="vertical-align: middle;">
                                Created At
                            </th>
                            <th style="vertical-align: middle;">
                                Action
                                @if( $vli->layer2Addresses()->count() < config( 'ixp_fe.layer2-addresses.customer_params.max_addresses' ) )
                                    &nbsp;<div class="btn-group btn-group-sm" id="add-btn" role="group">
                                     <a class="btn btn-white" id="add-l2a" title="Add a new MAC address">
                                    <span class="fa fa-plus"></span>
                                   </a>
                                  </div>
                                @else
                                    &nbsp;<div class="btn-group btn-group-sm" id="add-btn" role="group">
                                    <span class="btn btn-white disabled fa fa-plus" title="Maximum allowed MACs. Delete a MAC address first."></span>
                                  </div>
                                @endif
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
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a class="btn btn-white btn-view-l2a" id="view-l2a-{{ $l2a->id }}" data-object-mac="{!! ViewHelper::attr( $l2a->mac ) !!}" href="#" title="View">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        @if( $vli->layer2Addresses()->count() > config( 'ixp_fe.layer2-addresses.customer_params.min_addresses' ) )
                                           <a class="btn btn-white" id='d2f-list-delete-{{ $l2a->id }}' data-object-id="{{ $l2a->id }}" href="{{ route( 'l2-address@delete' , [ 'l2a' => $l2a->id, 'showFeMessage' => true  ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this MAC Address?" data-ixp-title="Delete MAC Address" data-ixp-background>
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        @endif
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
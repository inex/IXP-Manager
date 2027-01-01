@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
    $ppHasDuplex = $pp ? $pp->hasDuplexPort() : false;
@endphp

@section( 'page-header-preamble' )
    Patch Panel Port
    @if( $pp )
        - {{ $pp->name }} {{ !$pp->active ? '[Inactive]' : '' }}
    @endif
    {!! isset( $summary ) ? ' :: ' . e( $summary ) : '' !!}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ \Illuminate\Support\Facades\Request::url() }}" title="Refresh">
            <span class="fa fa-arrows-rotate"></span>
        </a>
        @if( $pp )
            <a class="btn btn-white" href="{{ route('patch-panel@edit' , [ 'pp' => $pp->id ] ) }}" title="Edit Patch Panel">
                <span class="fa fa-pencil"></span>
            </a>
            <a class="btn btn-white" href="{{ route('patch-panel@view' , [ 'pp' => $pp->id ] ) }}" title="View Patch Panel">
                <span class="fa fa-eye"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            @if( $pp )
                <div>
                    <h2>
                        Ports for {{ $pp->name }}
                        @if( $pp->colo_reference !== $pp->name )
                            (Colo Ref: {{ $pp->colo_reference }})
                        @endif
                        <small>
                            @php
                                $cabinet = $pp->cabinet;
                            @endphp
                            {{ $cabinet->name }}, {{ $cabinet->location->name }}
                            [{{ $pp->cableType() }}/{{ $pp->connectorType() }}]
                        </small>
                    </h2>
                </div>
            @endif

            {!! AlertContainer::html() !!}

            <span id="message-ppp"></span>

            <table id='table-ppp' class="collapse table table-striped" width="100%" data-ixp-list data-ixp-forget-order {!! $pp || isset( $summary ) ? 'data-paging="false"' : '' !!}>
                <thead class="table-light">
                    <tr>
                        <th data-visible="false" data-searchable="false">
                            Id
                        </th>
                        <th>
                            Name
                        </th>
                        @if( !$pp )
                            <th>
                                Patch Panel
                            </th>
                        @endif
                        <th>
                            Description / Switch / Port
                        </th>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th>
                            Colocation Ref
                        </th>
                        <th>
                            Flags
                        </th>
                        <th>
                            Assigned at
                        </th>
                        <th>
                            State
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $lastUsedNumber = 0;
                    @endphp
                    @foreach( $patchPanelPorts as $ppp )
                        @php
                            /** @var \IXP\Models\PatchPanelPort $ppp */
                            $potentialSlave = false; //$t->pp && $t->pp->hasDuplexPort() && !( $ppp->getNumber() % 2 ) && $ppp->isAvailableForUse();
                        @endphp
                            <tr {!! $potentialSlave ? 'class="potential-slave" style="display: none;"' : '' !!}>
                                <td>
                                    {{ $ppp->id }}
                                </td>
                                <td>
                                    <a href="{{ route( 'patch-panel-port@view' , [ 'ppp' => $ppp->id ] ) }} ">
                                        @php
                                            $num = floor( $ppp->number / 2 ) + ( $ppp->number % 2 );
                                            $name = $ppp->prefix . $ppp->number;
                                            $slaveName = '';
                                            if( $ppp->nbslave > 0 ) {
                                                $slaveName = $ppp->prefix . $ppp->slavenumber;
                                                $name .=  '/' . $slaveName .  ' (' . ( $ppp->number % 2 ? ( floor( $ppp->number / 2 ) ) + 1 : $ppp->number / 2 ) . ')';
                                            }
                                            if( $pp && $ppHasDuplex && ! ( $ppp->duplex_master_id !== null || $ppp->nbslave > 0 ) ){
                                                echo e( $name ) . ' <span class="potential-slave">(' . $num . ')</span>';
                                            } else {
                                                echo e( $name );
                                            }
                                            $lastUsedNumber = $num;
                                        @endphp
                                    </a>
                                </td>
                                @if( !$pp )
                                    <td>
                                        <a href="{{ route( 'patch-panel-port@list-for-patch-panel' , [ 'pp' => $ppp->patch_panel_id ] ) }}">
                                            {{ $ppp->ppname }}
                                        </a>
                                    </td>
                                @endif
                                <td>
                                    @if( trim( $ppp->description ) !== '' )
                                        {!! clean( @\parsedown( $ppp->description ) ) !!}
                                        {!! $ppp->switch_port_id ? "<br>" : "" !!}
                                    @endif
                                    @if( $ppp->switch_port_id )
                                        {{ $ppp->sname }} :: {{ $ppp->spname }}
                                    @endif
                                </td>
                                <td>
                                    @if( $ppp->customer_id )
                                        <a href="{{ route( "customer@overview" , [ 'cust' => $ppp->customer_id ] ) }}">
                                            {{ $ppp->cname }}
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    {{ $ppp->colo_circuit_ref }}
                                </td>
                                <td>
                                    <!-- FLAGS -->
                                    @if( $ppp->internal_use )
                                        <span class="badge text-bg-secondary" data-bs-toggle="tooltip" title="Internal Use">INT</span>
                                    @endif

                                    @if( isset( \IXP\Models\PatchPanelPort::$CHARGEABLES[ $ppp->chargeable ] ) && $ppp->chargeable !== \IXP\Models\PatchPanelPort::CHARGEABLE_NO )
                                        <span class="badge text-bg-secondary" data-bs-toggle="tooltip" title="{{ \IXP\Models\PatchPanelPort::$CHARGEABLES[ $ppp->chargeable ] ?? 'Unknown' }}">{!! env( 'CURRENCY_HTML_ENTITY', '&euro;' ) !!}</span>
                                    @endif

                                    @if( $ppp->files > 0 )
                                        <span class="badge text-bg-secondary" data-bs-toggle="tooltip" title="Files">F</span>
                                    @endif

                                    @if( trim( $ppp->notes ) !== '' )
                                        <span class="badge text-bg-secondary" data-bs-toggle="tooltip" title="Public Note">N+</span>
                                    @endif

                                    @if( trim( $ppp->private_notes ) !== '' )
                                        <span class="badge text-bg-secondary" data-bs-toggle="tooltip" title="Private Note">N-</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $ppp->assigned_at }}
                                </td>
                                <td>
                                    <span title="" class="badge text-bg-{{ \IXP\Models\PatchPanelPort::stateCssClass( $ppp->state, $isSuperUser ) }}">
                                        {{ $ppp->states() }}
                                    </span>
                                </td>
                                <td width="200px">
                                    <div class="btn-group btn-group-sm my-auto" role="group">

                                        @include( 'patch-panel-port/action-dd', [ 'ppp' => $ppp,
                                             'btnClass' => 'btn-group-sm', 'tpl' => 'index',
                                             'prefix' => $ppp->prefix, 'nbSlave' => $ppp->nbslave,
                                             'slaveName' => $slaveName, 'isSuperUser' => $isSuperUser ] )

                                        <a class="btn btn-white" title="History"
                                                href="{{ route( 'patch-panel-port@view' , [ 'ppp' => $ppp->id ] ) }}  ">
                                            <div class="d-flex mt-1">
                                                <i class="fa fa-folder-open"></i>
                                                <span class="badge text-bg-dark ms-1">{{ $ppp->histories }}</span>
                                            </div>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                </tbody>
            </table>
            @include( 'patch-panel-port/modal' )
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'patch-panel-port/js/index' )
    @include( 'patch-panel-port/js/action-dd' )
@endsection
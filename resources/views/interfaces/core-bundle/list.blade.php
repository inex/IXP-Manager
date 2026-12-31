@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Core Bundle / List
@endsection

@section( 'page-header-postamble' )
    <div class=" btn-group btn-group-sm" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/core-bundles/">
            Documentation
        </a>
        <a id="add-cb-wizard" type="button" class="btn btn-white" href="{{ route( 'core-bundle@create-wizard' ) }}">
            <i class="fa fa-plus"></i>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            {!! AlertContainer::html() !!}
            <table id='table-cb' class="table collapse table-striped w-100">
                <thead class="table-light">
                    <tr>
                        <th>
                            Description
                        </th>
                        <th>
                            Type
                        </th>
                        <th>
                            Enabled
                        </th>
                        <th>
                            Switch A
                        </th>
                        <th>
                            Switch B
                        </th>
                        <th>
                            Capacity
                        </th>
                        <th>
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach( $cbs as $cb )
                        @php
                            /** @var \IXP\Models\CoreBundle $cb */
                            $clsNb      = $cb->coreLinks->count();
                            $piSpeed    = $cb->speedPi();
                        @endphp
                        <tr>
                            <td>
                                {{ $cb->description }}
                            </td>
                            <td>
                                {{ $cb->typeText() }}
                            </td>
                            <td>
                                @if( !$cb->enabled )
                                    <i class="fa fa-xmark"></i>
                                @elseif( $cb->enabled && $cb->allCoreLinksEnabled() )
                                    <i class="fa fa-check"></i>
                                @else
                                    <span class="badge text-bg-warning">
                                        {{ $cb->coreLinks()->active()->count() }} / {{ $clsNb }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{ $cb->switchSideX( true )->name }}
                            </td>
                            <td>
                                {{ $cb->switchSideX( false )->name }}
                            </td>
                            <td data-sort="{{ $clsNb * $piSpeed }}" >
                                {{ ViewHelper::scaleBits(  $clsNb * $piSpeed * 1000000, 0 ) }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a id="edit-cb-{{ $cb->id }}" class="btn btn-white" href="{{ route( 'core-bundle@edit' , [ 'cb' => $cb->id ] ) }}" title="Edit">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                <tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-10 offset-sm-1">
            <p class="fst-italic">
                <br><br>
                <sup>*</sup> Operational means the number of enabled core links for which both sides had a SNMP IFace operational state of 'up' the last time the switch
                was polled (typically every 5 mins).
            </p>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'interfaces/core-bundle/js/list' )
@endsection
@extends( 'layouts/ixpv4' )

{{-- ************************************************************************************************************
**
** This template describes the create / edit virtual interface page which lists a virtual interface's
** details, its physical and vlan interfaces and any configured sflow receivers.
**
** This template is broken up for simplicity with each indepentant element loaded from the add/ directory.
**
************************************************************************************************************ --}}

@section( 'page-header-preamble' )
    (Virtual) Interfaces /
    {{ $vi ? 'Edit' : 'Create' }}
    Virtual Interface
@endsection

@section( 'page-header-postamble' )
    <div class=" btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ route( 'virtual-interface@list' ) }}" title="list">
            <i class="fa fa-table-list"></i>
        </a>
        <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-plus"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ route( 'virtual-interface@wizard' ) }}" >
                Create Interface Wizard...
            </a>
            <a class="dropdown-item" href="{{ route( 'virtual-interface@create' ) }}" >
                Virtual Interface Only...
            </a>
        </ul>

        @if( $vi && !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\VirtualInterface::class, 'logSubject') )
            <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'VirtualInterface' , 'model_id' => $vi->id ] ) }}">
                View logs
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            <div id="instructions-alert" class="alert alert-info mt-4 collapse" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center">
                        <i class="fa fa-question-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <b>Instructions: </b> You are strongly advised to review <a href="https://docs.ixpmanager.org/latest/usage/interfaces/">the documentation</a> before adding / editing interfaces
                        on a production system.
                    </div>
                </div>
            </div>
            {!! AlertContainer::html() !!}

            @include( 'interfaces/virtual/add/vi-details' )

            @if( $vi )
                @include( 'interfaces/virtual/add/pi' )

                @if( !$cb )
                    @include( 'interfaces/virtual/add/vli' )
                    @include( 'interfaces/virtual/add/sfr' )
                @endif

            @endif
        </div>
    </div>

    @if( $vi )
        <template id="duplicate-vli">
            <p>
                Duplicating a VLAN interface allows you to copy IP addresses and other settings to a new VLAN
                interface on another VLAN. Typical use cases for this is creating a quarantine VLAN interface
                on an 802.1q tagged port for example.
            </p>
            <p>
                Duplicating can also be used to copy all values to a new VLAN without needing to remember / create the
                matching IP addresses. In this case, copy and then delete the older VLAN interface.
            </p>
            <p>
                <b>
                    While IXP Manager will let you create multiple VLAN interfaces on an untagged port, it is
                    only a convenience for the above but may have unexpected consequences in production.
                </b>
            </p>
            <p>
                <label for="duplicateTo" class="form-label">Please select the VLAN:</label>
                <select id="duplicateTo" class="chzn-select-deselect" data-placeholder="Select a VLAN...">
                    <option value=""></option>
                    @foreach( $vlans as $vl )
                        <option value="{{ $vl->id }}">{{ $vl->name }}</option>
                    @endforeach
                </select>
            </p>
        </template>
    @endif
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'interfaces/virtual', 'data' => [ 'duplicateUrl' => url( 'admin/interfaces/vlan/duplicate' ) ] ] )
@endsection

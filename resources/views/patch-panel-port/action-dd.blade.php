@use( 'IXP\Models\PatchPanelPort' )
<div class="btn-group {{ $btnClass }} " role="group">
    <button type="button" class="btn btn-white dropdown-toggle extra-action" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        Action
    </button>

    <ul class="dropdown-menu dropdown-menu-end">
        @if( $tpl === "index" )
            <a class="dropdown-item btn-edit-notes" data-object-id="{{ $ppp->id }}"  href="{{ url()->current() }}" >
                Notes...
            </a>

            <li role="separator" class="divider"></li>

            @if( $ppp->state === PatchPanelPort::STATE_AVAILABLE || $ppp->state === PatchPanelPort::STATE_RESERVED || $ppp->state === PatchPanelPort::STATE_PREWIRED )
                <a class="dropdown-item" id="allocate-{{ $ppp->id }}" href="{{ route ( 'patch-panel-port@edit-allocate' , [ 'ppp' => $ppp->id ] ) }}">
                    Allocate
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_AVAILABLE )
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" id="prewired-{{ $ppp->id }}" href="{{ route ( 'patch-panel-port@edit-prewired' , [ 'ppp' => $ppp->id ] ) }}">
                    Set Prewired
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_PREWIRED )
                <div class="dropdown-divider"></div>
                <a class="dropdown-item btn-change-status" data-ixp-submit href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AVAILABLE ] ) }}">
                    Unset Prewired
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_AVAILABLE )
                <div class="dropdown-divider"></div>
                <a class="dropdown-item btn-change-status" data-ixp-submit href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_RESERVED ] ) }}">
                    Mark as Reserved
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_RESERVED )
                <div class="dropdown-divider"></div>
                <a class="dropdown-item btn-change-status" data-ixp-submit href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AVAILABLE ] ) }}">
                    Unreserve
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_AWAITING_XCONNECT )
                <a class="dropdown-item btn-set-connected" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_CONNECTED ] ) }}">
                    Set Connected
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_AWAITING_XCONNECT || $ppp->state === PatchPanelPort::STATE_CONNECTED )
                <a class="dropdown-item btn-request-cease" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_AWAITING_CEASE ] ) }}">
                    Set Awaiting Cease
                </a>
            @endif

            @if( $ppp->state === PatchPanelPort::STATE_AWAITING_XCONNECT || $ppp->state === PatchPanelPort::STATE_CONNECTED || $ppp->state === PatchPanelPort::STATE_AWAITING_CEASE )
                <a class="dropdown-item btn-set-ceased" data-object-id="{{ $ppp->id }}"   href="{{ route( 'patch-panel-port@change-status' , [ 'ppp' => $ppp->id , 'status' => PatchPanelPort::STATE_CEASED ] ) }}">
                    Set Ceased
                </a>
            @endif

            <div class="dropdown-divider"></div>
            <a class="dropdown-item btn-upload-file" href="{{ route( 'patch-panel-port-file@upload', [ 'ppp' => $ppp->id ] ) }}" title="Attach file">
                Attach file...
            </a>

            <div class="dropdown-divider"></div>
        @endif

        @if( $ppp->customer_id )
            <a class="dropdown-item" href="{{ route( 'patch-panel-port-email@form',  [ 'ppp' => $ppp->id , 'type' => PatchPanelPort::EMAIL_CONNECT ]    ) }}">Email - Connect</a>
            <a class="dropdown-item" href="{{ route( 'patch-panel-port-email@form',  [ 'ppp' => $ppp->id , 'type' => PatchPanelPort::EMAIL_CEASE ]      ) }}">Email - Cease</a>
            <a class="dropdown-item" href="{{ route( 'patch-panel-port-email@form',  [ 'ppp' => $ppp->id , 'type' => PatchPanelPort::EMAIL_INFO ]       ) }}">Email - Information</a>
            <a class="dropdown-item" href="{{ route( 'patch-panel-port-email@form',  [ 'ppp' => $ppp->id , 'type' => PatchPanelPort::EMAIL_LOA ]        ) }}">Email - LoA</a>

            @if( $isSuperUser )
                <div class="dropdown-divider"></div>
            @endif
        @endif

        @if( $tpl === "index" )
            @if( in_array( $ppp->state, PatchPanelPort::$ALLOCATED_STATES ) && $ppp->customer_id )
                <a class="dropdown-item" href="{{ route( 'patch-panel-port-loa@download' , [ 'ppp' => $ppp->id ] ) }}">
                    Download LoA
                </a>
                <a class="dropdown-item" target="_blank" href="{{ route( 'patch-panel-port-loa@view' , [ 'ppp' => $ppp->id ] ) }}">
                    View LoA
                </a>
                <div class="dropdown-divider"></div>
            @endif

              <a class="dropdown-item" href="{{ route( 'patch-panel-port@view' , [ 'ppp' => $ppp->id ] ) }}">
                  View
              </a>
              <a class="dropdown-item" href="{{ route( 'patch-panel-port@edit' , [ 'ppp' => $ppp->id ] ) }}">
                  Edit
              </a>
            <div class="dropdown-divider"></div>
        @endif

        @if( $isSuperUser )
            <li id="danger-dropdown-{{ $ppp->id }}" class="dropdown-submenu">
                <a class="dropdown-item submenu" tabindex="-1" href="#" >
                    Admin Actions <i class="fa fa-caret-down"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-l">
                    <li class="dropdown-header">DANGER AREA</li>
                    <a class="dropdown-item btn-delete-ppp" data-ixp-title="Delete Port"
                       data-ixp-confirm="Do you really want to delete this port? WARNING: Deletion is permanent and will remove the port from the patch panel including all history and files."
                       data-ixp-detail="{{ $slaveName ? 'As this is a duplex port, both individual ports will be deleted. If you do not want this, then split the port first.' : '' }}" tabindex="-1" data-object-id="{{ $ppp->id }}" href="{{ route( 'patch-panel-port@delete', [ 'ppp' => $ppp->id ] ) }}">
                      Delete Port
                    </a>

                    @if( $nbSlave > 0 )
                        <a class="dropdown-item btn-split-ppp" data-ixp-title="Split Port" data-ixp-method="put" data-ixp-button="Split"
                           data-ixp-confirm="Do you really want to split this port?"
                           data-ixp-detail="The slave port ({{ $slaveName }}) will be removed from the master port ({{ $prefix . $ppp->number }}) and marked as available. If you want to split the other way ({{ $slaveName }} as master), split now and then use the move function on ({{ $prefix . $ppp->number }}) afterwards." data-object-id="{{ $ppp->id }}" tabindex="-1" href="{{ route( 'patch-panel-port@split', [ 'ppp' => $ppp->id ] ) }}">
                          Split Port
                        </a>
                    @endif
                    <a class="dropdown-item" tabindex="-1" href="{{ route('patch-panel-port@move-form' , [ 'ppp' => $ppp->id ] ) }}">
                      Move Port
                    </a>
                    <input type="hidden" value="{{ $ppp->patch_panel_id }}" id="pp-id-admin-actions">
                </ul>
            </li>
        @endif
    </ul>
</div>
<div class="card mb-4">
    <div class="card-header d-flex">
        <h3>
            Historical Cross Connects
        </h3>
    </div>
    <div class="card-body">
        <table class="table table-striped collapse w-100" data-ixp-list="plain">
            <thead class="table-light">
            <tr>
                <th>
                    Name
                </th>
                <th>
                    Colocation Circuit Ref
                </th>
                <th>
                    Location
                </th>
                <th>
                    Cabinet
                </th>
                <th>
                    Assigned At
                </th>
                <th>
                    Disconnected At
                </th>
            </tr>
            </thead>
            <tbody>
                @foreach( $crossConnectsHistory as $hist )
                    @php
                        /** @var $hist \IXP\Models\PatchPanelPortHistory */
                        $ppp  = $hist->patchPanelPort;
                        $pp   = $ppp->patchPanel;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route( "patch-panel-port@view" , [ "ppp" => $hist->patch_panel_port_id ] ) }}">
                                {{ $pp->name }} ::
                                {{ $ppp->name() }}
                            </a>
                        </td>

                        <td>
                            {{ $hist->colo_circuit_ref }}
                        </td>
                        <td>
                            {{ $pp->cabinet->location->name }}
                        </td>
                        <td>
                            {{ $pp->cabinet->name }}
                        </td>
                        <td>
                            {{ $hist->assigned_at }}
                        </td>
                        <td>
                            {{ $hist->ceased_at }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
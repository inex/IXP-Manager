@php
    /** @var \IXP\Models\PatchPanelPort[] $ppps */
    $ppps = $results;
@endphp

<table class="table table-striped w-100" data-ixp-list="plain">
    <thead class="table-light">
        <tr>
            <th>
                Facility
            </th>
            <th>
                Cabinet
            </th>
            <th>
                Patch Panel
            </th>
            <th>
                Port
            </th>
            <th>
                {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
            </th>
            <th>
                Colo Ref
            </th>
            <th>
                Colo Billing Ref
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach( $ppps as $ppp )
            <tr>
                <td>
                    {{ $ppp->patchPanel->cabinet->location->name }}
                </td>
                <td>
                    {{ $ppp->patchPanel->cabinet->name }}
                </td>
                <td>
                    <a href="{{ route( 'patch-panel-port@list-for-patch-panel', [ 'pp' => $ppp->patch_panel_id ] ) }}">
                        {{ $ppp->patchPanel->name }}
                    </a>
                </td>
                <td>
                    <a href="{{ route( 'patch-panel-port@view', [ 'ppp' => $ppp->id ] ) }}">
                        {{ $ppp->name() }}
                    </a>
                </td>
                <td>
                    @if( $ppp->customer )
                        {{ $ppp->customer->getFormattedName() }}
                    @endif
                </td>
                <td>
                    <code>{{ $ppp->colo_circuit_ref }}</code>
                </td>
                <td>
                    <code>{{ $ppp->colo_billing_ref }}</code>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
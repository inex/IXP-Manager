<div class="card mb-4">
    <div class="card-header d-flex">
        <h3>
            Cross Connect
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
                    @if( $isSuperUser )
                        <th>
                            Ticket Ref
                        </th>
                    @endif
                    <th>
                        State
                    </th>
                    <th>
                        Location
                    </th>
                    @if( $isSuperUser )
                        <th>
                            Cabinet
                        </th>
                    @endif
                    <th>
                        Assigned At
                    </th>
                    <th>
                        Chargeable
                    </th>
                    <th>
                        Owned By
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach( $crossConnects as $ppp )
                    @php
                        /** @var $ppp \IXP\Models\PatchPanelPort */
                        $pp = $ppp->patchPanel;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route( "patch-panel-port@view" , [ "ppp" => $ppp->id ] ) }}">
                                {{ $pp->name }}
                                {{ $ppp->name() }}
                            </a>
                        </td>
                        <td>
                            {{ $ppp->colo_circuit_ref }}
                        </td>
                        @if( $isSuperUser )
                            <td>
                                {{ $ppp->ticket_ref }}
                            </td>
                        @endif
                        <td>
                            <span class="badge text-bg-{{ $ppp->stateCssClass( $ppp->state, $isSuperUser ) }}">
                            {{ $ppp->states() }}
                            </span>
                        </td>
                        <td>
                            {{ $pp->cabinet->location->name }}
                        </td>
                        @if( $isSuperUser )
                            <td>
                                {{ $pp->cabinet->name }}
                            </td>
                        @endif
                        <td>
                            {{ $ppp->assigned_at }}
                        </td>
                        <td>
                            {{ $ppp->chargeable() }}
                        </td>
                        <td>
                            {{ $ppp->ownedBy() }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if( $isSuperUser )
    @include( 'customer/overview-tabs/cross-connect-history' )
@endif

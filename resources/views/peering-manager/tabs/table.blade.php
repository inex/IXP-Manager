<div class="row">
    <div class="col-sm-12">
        <table class="table table-bordered table-striped collapse" style="width: 100%" data-ixp-list="plain">
            <thead class="table-light">
                <tr>
                    <th>
                        Member
                    </th>
                    <th>
                        ASN
                    </th>
                    <th>
                        Policy
                    </th>
                    @foreach( $vlans as $vlan )
                        @php
                            $vlanid = $vlan->number;
                        @endphp
                        @if( isset( $me[ 'vlan_interfaces' ][ $vlanid ] ) )
                            <th>
                                {{ $vlan->name }}
                            </th>
                        @endif
                    @endforeach
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach( $listOfCusts as  $as => $p )
                    @php
                        $peer = $custs[ $as ];
                        $cid = $peer[ "id" ];
                    @endphp

                    @if( $p )
                        <tr>
                            <td id="peer-name-{{ $cid }}">
                                {{ $peer[ "name" ] }}
                            </td>
                            <td>
                                {{ $peer[ "autsys" ] }}
                            </td>
                            <td>
                                {{ $peer[ "peeringpolicy" ] }}
                            </td>
                            @foreach( $vlans as $avlan )
                                @php
                                    $vlan = $avlan->number;
                                @endphp
                                @if( isset( $peer[ $vlan ] ) )
                                    <td>
                                        @foreach( $protos as $proto )
                                            @if( isset( $peer[ $vlan ][ $proto ] ) )
                                                <span class="badge {{ ( $peer[ $vlan ][ $proto ] )? "text-bg-success" : "text-bg-danger" }}" >
                                                    IPv{{ $proto }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </td>
                                @elseif( isset( $me[ "vlan_interfaces" ][ $vlan ] ) )
                                    <td></td>
                                @endif
                            @endforeach
                            <td>
                                <div class="btn-group btn-group-sm my-auto">
                                    <button id="peering-request-{{ $cid }}"
                                            data-object-id="{{ $cid }}"
                                            data-days="{{ isset( $peers[ $cid ] ) ? $peers[ $cid ][ "email_days" ] : -1 }}"
                                            class="btn btn-white btn-sm peering-request" {{ !$peer[ "ispotential" ] ? "disabled" : "" }}>
                                        <i id="peering-request-icon-{{ $cid }}"
                                           class="fa  {{ isset( $peers[ $cid ][ "emails_sent"] ) && $peers[ $cid ][ "emails_sent" ] ? "fa-rotate-right" : "fa-envelope" }}"></i> Request Peering
                                    </button>

                                    <button id="peering-notes-{{ $cid }}" class="btn btn-white btn-sm peering-note" data-object-id="{{ $cid }}">
                                        <i id="peering-notes-icon-{{ $cid }}" class="fa fa-star" {!! isset( $peers[ $cid ][ "notes" ] ) && strlen( $peers[ $cid ][ "notes" ] ) ?: "style='color:lightgrey'" !!}></i> Notes
                                    </button>

                                    <button id="dropdown-mark-peering-{{ $cid }}" class="btn btn-sm {{ isset( $peers[ $cid ] ) && ( $peers[ $cid ][ "peered"] || $peers[ $cid ][ "rejected" ] ) ? "btn-info" : "btn-white" }} dropdown-toggle" data-bs-toggle="dropdown"></button>

                                    <div class="dropdown-menu" >
                                        <form id="form-mark-peered-{{ $cid }}" method="POST" action="{{ route('peering-manager@mark-peering', [ 'peer' => $cid ] ) }}">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="status" value="peered">
                                            <button type="submit" class="dropdown-item" id="mark-peered-{{ $cid }}">
                                                @if( isset( $peers[ $cid ] ) && $peers[ $cid ][ "peered" ] )
                                                    Unmark as Peered
                                                @else
                                                    Move to Peered
                                                @endif
                                            </button>
                                        </form>

                                        <form id="form-mark-rejected-{{ $cid }}" method="POST" action="{{ route('peering-manager@mark-peering', [ 'peer' => $cid ] ) }}">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="dropdown-item" id="mark-rejected-{{ $cid }}">
                                                @if( isset( $peers[ $cid ] ) && $peers[ $cid ][ "rejected" ] )
                                                    Unmark as Rejected / Ignored
                                                @else
                                                    Move to Rejected / Ignored
                                                @endif
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        <input id="custid" type="hidden" value="{{ $c->id }}">
    </div>
</div>
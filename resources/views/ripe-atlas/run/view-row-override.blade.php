@php
    // due to how PHP Foil passes data, we reassign this so we can copy and paste normal list code if we want.
    // see http://www.foilphp.it/docs/DATA/PASS-DATA.html
    $row = $data[ 'item' ];
@endphp
    <tr>
        <th>
            VLAN
        </th>
        <td>
            <a href="{{ route( 'vlan@view', [ 'id' => $row[ 'vlan_id' ] ] ) }}">
                {{ $row[ 'vlan_name' ] }}
            </a>
        </td>
    </tr>
    <tr>
        <th>
            Protocol
        </th>
        <td>
            {{ \IXP\Models\Router::$PROTOCOLS[ $row[ 'protocol' ] ] }}
        </td>
    </tr>
    <tr>
        <th>
            Total
        </th>
        <td>
            <span class='badge text-bg-secondary' data-bs-toggle='tooltip' data-bs-placement='top' title='Number of ATLAS measurements created'>
                {{ $row[ 'nb_am_created' ] }} / {{ $row[ 'nb_am' ] }}
            </span>

            <span class='badge text-bg-secondary' data-bs-toggle='tooltip' data-bs-placement='top' title='Number of ATLAS measurements started'>
                {{ $row[ 'nb_am_started' ] }} / {{ $row[ 'nb_am' ] }}
            </span>

            <span class='badge text-bg-secondary' data-bs-toggle='tooltip' data-bs-placement='top' title='Number of ATLAS measurements completed'>
                {{ $row[ 'nb_am_stopped' ] }} / {{ $row[ 'nb_am' ] }}
            </span>
        </td>
    </tr>
    <tr>
        <th>
            Created At
        </th>
        <td>
            {{ $row[ 'created_at' ] ? Carbon\Carbon::parse( $row[ 'created_at' ] ) : '' }}
        </td>
    </tr>
    <tr>
        <th>
            Scheduled At
        </th>
        <td>
            {{ $row[ 'scheduled_at' ] ? Carbon\Carbon::parse( $row[ 'scheduled_at' ] ) : '' }}
        </td>
    </tr>
    <tr>
        <th>
            Started At
        </th>
        <td>
            @if( $row[ 'started_at' ] )
                {{ Carbon\Carbon::parse( $row['started_at'] ) }}
            @else
                <span class="badge text-bg-info">
                    Waiting for run Action
                </span>
            @endif
        </td>
    </tr>
    <tr>
        <th>
            Completed At
        </th>
        <td>
            @if( $row[ 'completed_at' ] )
                {{ Carbon\Carbon::parse( $row['completed_at'] ) }}
            @else
                <span class="badge text-bg-info">
                Running
            </span>
            @endif
        </td>
    </tr>
    <tr>
        <th>
            Updated At
        </th>
        <td>
            {{ $row[ 'updated_at' ] ? Carbon\Carbon::parse( $row[ 'updated_at' ] ) : '' }}
        </td>
    </tr>

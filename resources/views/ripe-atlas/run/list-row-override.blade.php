@php
        // due to how PHP Foil passes data, we reassign this so we can copy and paste normal list code if we want.
        // see http://www.foilphp.it/docs/DATA/PASS-DATA.html
    use IXP\Models\Router;
@endphp

<tr>
    <td>
        <a href="{{ route( 'vlan@view', [ 'id' => $row[ 'vlan_id' ] ] ) }}">
            {{ $row[ 'vlan_name' ] }}
        </a>
    </td>
    <td>
        {{ Router::$PROTOCOLS[ $row[ 'protocol' ] ] }}
    </td>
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

    <td>
        {{ Carbon\Carbon::parse( $row[ 'created_at' ] ) }}
    </td>

    <td>
        {{ $row[ 'scheduled_at' ] ? Carbon\Carbon::parse( $row['scheduled_at'] ) : '' }}
    </td>

    <td>
        @if( $row[ 'started_at' ] && $row[ 'nb_am_created' ] !== 0 )
            {{ Carbon\Carbon::parse( $row['started_at'] ) }}
        @else
            <span class="badge text-bg-info">
                Waiting for run Action
            </span>
        @endif
    </td>

    <td>
        @if( $row[ 'completed_at' ] )
            {{ Carbon\Carbon::parse( $row['completed_at'] ) }}
        @else
            <span class="badge text-bg-info">
                Running
            </span>
        @endif
    </td>

    <td>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
                <i class="fa fa-eye"></i>
            </a>

            <a class="btn btn-white {{ $row[ 'nb_am' ] !== 0 ?: 'disabled' }}"  href="{{ route('ripe-atlas/measurements@list' , [ 'atlasrun' => $row[ 'id' ] ] ) }}" title="Show atlas measurements">
                <i class="fa fa-table-list"></i>
            </a>

            <a class="btn btn-white"  href="{{ route('ripe-atlas/measurements@matrix' , [ 'atlasRun' => $row[ 'id' ] ] ) }}" title="Show atlas measurements matrix">
                <i class="fa fa-file-lines"></i>
            </a>

            <a class="btn btn-white {{ $row[ 'completed_at' ] ?: 'disabled' }}" id='d2f-list-delete-{{ $row[ 'id' ] }}' href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ] ) }}" title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                <i class="fa fa-trash"></i>
            </a>

            <button id="d2f-more-options" type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item {{ ( $row[ 'completed_at' ] || $row[ 'started_at' ] ) && $row[ 'nb_am_created' ] !== 0 ? 'disabled' : '' }}" name="atlas-run-measurements-run"
                   href="{{ route( 'ripe-atlas/measurements@run-measurements' , [ 'atlasrun' => $row[ 'id' ] ] ) }}" data-ixp-title="Run atlas measurements" data-ixp-confirm="Do you really want to run atlas measurements?" data-ixp-button="Submit" data-ixp-style="primary" data-ixp-method="post" >
                    Run Measurements
                </a>
                <a class="dropdown-item {{ $row[ 'completed_at' ] || ( $row[ 'nb_am_created' ] === $row[ 'nb_am_stopped' ] && $row[ 'nb_am_created' ] !== 0  )? 'disabled' : '' }}" name="atlas-run-measurements-update" data-ixp-method="put"
                   href="{{ route('ripe-atlas/measurements@update-measurements', [ 'atlasrun' => $row[ 'id' ] ] ) }}" data-ixp-title="Update atlas measurements" data-ixp-confirm="Do you really want to update atlas measurements?" data-ixp-button="Submit" data-ixp-style="primary" >
                    Update Measurements
                </a>
                <a class="dropdown-item" name="atlas-run-measurements-stop" href="{{ route( "ripe-atlas/measurements@stop-measurements" , [ 'atlasrun' => $row[ 'id' ] ] ) }} "
                   data-ixp-method="put" data-ixp-title="Stop all atlas measurements" data-ixp-confirm="Do you really want to stop all atlas measurements?" data-ixp-button="Submit" data-ixp-style="primary" >
                    Stop All Measurements
                </a>
                <a class="dropdown-item {{ !$row[ 'completed_at' ] ?: 'disabled' }}" name="atlas-run-request-complete" href="{{ route( $feParams->route_prefix . "@complete-run", [ 'atlasrun' => $row[ 'id' ] ] ) }}"
                   data-ixp-method="put" data-ixp-title="Complete atlas measurements" data-ixp-confirm="Do you really want to complete atlas measurements?" data-ixp-button="Submit" data-ixp-style="primary">
                    Complete Request
                </a>
            </ul>
        </div>
    </td>
</tr>
@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
    @if( $isSuperUser )
        <a href="{{ route( "customer@overview" , [ 'cust' => $customer->id ] ) }}">
            {{ $customer->name }}
        </a>
        /
    @endif
    IRRDB {{ $type === "asn" ? 'ASNs' : 'Prefixes' }} IPv{{ $protocol }} Entries ({{ count( $irrdbList ) }})
@endsection

@section( 'page-header-postamble' )
      <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              View / Update IRRDB Entries
          </button>

          <div class="dropdown-menu dropdown-menu-end scrollable-dropdown">
              @if( $customer->isIPvXEnabled( 4 ) )
                  <a class="dropdown-item {{ !request()->is( "irrdb/*/asn/4" ) ?: 'active' }}" href="{{ route( "irrdb@list", [ "cust" => $customer->id, "type" => "asn", "protocol" => 4 ] ) }}">IPv4 IRRDB ASNs</a>
                  <a class="dropdown-item {{ !request()->is( "irrdb/*/prefix/4" ) ?: 'active' }}" href="{{ route( "irrdb@list", [ "cust" => $customer->id, "type" => "prefix", "protocol" => 4 ] ) }}">IPv4 IRRDB Prefixes</a>
              @endif
              @if( $customer->isIPvXEnabled( 6 ) )
                  <a class="dropdown-item {{ !request()->is( "irrdb/*/asn/6" ) ?: 'active' }}" href="{{ route( "irrdb@list", [ "cust" => $customer->id, "type" => "asn", "protocol" => 6 ] ) }}">IPv6 IRRDB ASNs</a>
                  <a class="dropdown-item {{ !request()->is( "irrdb/*/prefix/6" ) ?: 'active' }}" href="{{ route( "irrdb@list", [ "cust" => $customer->id, "type" => "prefix", "protocol" => 6 ] ) }}">IPv6 IRRDB Prefixes</a>
              @endif
          </div>

          <button type="submit" form="irrdb-update-form" class="btn btn-primary">
              Update {{ $type === "asn" ? 'ASNs' : 'Prefixes' }}
          </button>
      </div>

      <form id="irrdb-update-form" method="POST" action="{{ route( "irrdb@update", [ "cust" => $customer->id, "type" => $type, "protocol" => $protocol ] ) }}">
          <input type="hidden" name="_token" value="{{ csrf_token() }}">
      </form>
@endsection

@section( 'content' )
  <div class="row">
      <div class="col-md-12">
          {!! AlertContainer::html() !!}
          @if( $updatingIrrdb || $updatedIrrdb )
              <div class="alert alert-info" role="alert">
                  @if( $updatingIrrdb )
                      <p>
                          Our queue runner is updating the IRRDB entries for you.
                      </p>
                      <p>
                          Please wait a few moments and then <a href="{{ route( "irrdb@list", [ "cust" => $customer->id, "type" => $type, "protocol" => $protocol ] ) }}">click
                              here to refresh the page</a>.
                      </p>
                  @else
                      The IRRDB update process has completed. {{ $updatedIrrdb[ "msg" ] }}
                      <br/><br/>
                      There are a total of {{ $updatedIrrdb[ "v" . $protocol ][ "count" ] }} IPv{{ $protocol }} {{ $type === "asn" ? 'ASNs' : 'prefixes' }}
                      of which <b>{{ count( $updatedIrrdb[ "v" . $protocol ][ "new" ] ) }} are new and have been added;
                      and {{ count( $updatedIrrdb[ "v" . $protocol ][ "stale" ] ) }} are stale and have been removed</b>.

                      @if( count( $updatedIrrdb[ "v" . $protocol ][ "new" ] ) > 0 )
                          <br><br>
                          <h6>New/Added IPv{{ $protocol }} {{ $type === "asn" ? 'ASNs' : 'Prefixes' }}</h6>
                          <ul>
                              @foreach( $updatedIrrdb[ "v" . $protocol ][ "new" ] as $new )
                                  <li> {{ $new }} </li>
                              @endforeach
                          </ul>
                      @endif

                      @if( count( $updatedIrrdb[ "v" . $protocol ][ "stale" ] ) > 0 )
                          <br><br>
                          <h6>Stale/Removed IPv{{ $protocol }} {{ $type === "asn" ? 'ASNs' : 'Prefixes' }}</h6>
                          <ul>
                              @foreach( $updatedIrrdb[ "v" . $protocol ][ "stale" ] as $stale )
                                  <li> {{ $stale[$type] }} </li>
                              @endforeach
                          </ul>
                      @endif
                  @endif
              </div>
          @endif
          <table id='irrdb-list' class="table collapse table-striped table-responsive-ixp-with-header" width="100%">
              <thead class="table-light">
                  <tr>
                      <th>
                          {{ $type === "asn" ? 'ASN' : 'Prefix' }}
                      </th>
                      <th>
                          First seen
                      </th>
                      <th>
                          Last seen
                      </th>
                  </tr>
              </thead>
              <tbody>
                  @foreach( $irrdbList as $irrdb )
                      <tr>
                          <td>
                              {!! $type === "asn" ? ViewHelper::asNumber( $irrdb[ "asn" ] ) : ViewHelper::whoisPrefix( $irrdb[ "prefix" ] ) !!}
                          </td>
                          <td>
                              {{ $irrdb[ "first_seen" ] ?? "" }}
                          </td>
                          <td>
                              {{ $irrdb[ "last_seen" ] ?? "" }}
                          </td>
                      </tr>
                  @endforeach
              <tbody>
          </table>

          @if( $updatedIrrdb )
              <div class="alert alert-info tw:mt-16">
                  <p>
                      Note that we cache this information for 15 minutes. The above prefix(es) were found at
                      {{ $updatedIrrdb['found_at']->format('Y-m-d H:i:s') }} and will not be refreshed until {{ $updatedIrrdb['found_at']->copy()->addMinutes(15)->format('H:i:s') }}.

                  </p>
                  @if( $isSuperUser )
                      <p>
                          The network / database / processing effort was:
                          {{ $updatedIrrdb['netTime'] }}s / {{ $updatedIrrdb['dbTime'] }}s / {{ $updatedIrrdb['procTime'] }}s.
                      </p>
                      <p>
                          <b>It looks like you're a super admin!</b>
                          You can <button type="submit" form="irrdb-update-form" name="reset_cache" value="1" class="btn btn-link p-0 align-baseline">force a cache refresh by clicking here</button>.
                      </p>
                  @endif
              </div>
          @endif
      </div>
  </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $(document).ready( function() {
            $('.table-responsive-ixp-with-header').show();

            $('.table-responsive-ixp-with-header').DataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: true,
                paging: false,
                columnDefs: [
                    { responsivePriority: 1, targets: 0 },
                    { responsivePriority: 2, targets: -1 }
                ],
            } );
        });
    </script>
@endsection
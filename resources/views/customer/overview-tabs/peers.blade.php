@if( $peers )
    <div class="card">
        <div class="card-header">
            <ul class="nav nav-pills card-header-pills">
                <li class="nav-item" id="peering-potential-li" role="potential-peers" >
                    <a class="nav-link active" data-bs-toggle="tab" href="#potential-peers">
                      Potential Peers
                    </a>
                </li>
                <li class="nav-item"  id="peering-peers-li" role="peered-peers">
                    <a class="nav-link" data-bs-toggle="tab" href="#peered-peers">
                      Peers
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content">
                <div id="potential-peers" class="tab-pane fade show active">
                    @include( 'customer/overview-tabs/peers/table' , [ "listOfCusts" =>  $peers[ "potential" ] ] )
                </div>
                <div id="peered-peers" class="tab-pane fade">
                    @include( 'customer/overview-tabs/peers/table' , [ "listOfCusts" => $peers[ "peered" ] ] )
                </div>
            </div>
        </div>
    </div>

    @include( 'customer/js/overview/peers', [ "peers" => $peers ] )
@else
    <script type="module">
        $( '.peers-tab' ).remove();
    </script>
@endif
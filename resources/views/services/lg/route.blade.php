<div class="modal-header">
    <h4 class="modal-title" id="myModalLabel">
        Route Details - <code>{{ $net }}</code>
        @if( $source === 'table' )
            in table <code>{{ $name }}</code>
        @else
            as received from protocol <code>{{ $name }}</code>
        @endif
    </h4>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
<div class="modal-body">
    @if( isset( $content->routes ) )
        @foreach( $content->routes as $r )
          <table class="table table-striped text-monospace" style="font-size: 14px;">
              <tbody>
                  <tr>
                      <td>
                          <b>Network</b>
                      </td>
                      <td>
                          {{ $r->network }}
                      </td>
                  </tr>
                  <tr>
                      <td>
                          <b>Gateway</b>
                      </td>
                      <td>
                          {{ $r->gateway }}
                          &nbsp;&nbsp;
                          @if( $r->primary )
                              <span class="badge badge-success">
                                  PRIMARY
                              </span>
                          @else
                              <span class="badge badge-warning">
                                  NOT PRIMARY
                              </span>
                          @endif
                      </td>
                  </tr>
                  <tr>
                      <td>
                          <b>From Protocol</b>
                      </td>
                      <td>
                          {{ $r->from_protocol }}
                      </td>
                  </tr>
                  <tr>
                      <td>
                          <b>Age</b>
                      </td>
                      <td>
                          {{ isset( $r->age ) && $r->age ? date( "Y-m-d H:i:s", strtotime( $r->age ) ) : '' }}
                      </td>
                  </tr>
                  <tr>
                      <td>
                          <b>Metric</b>
                      </td>
                      <td>
                          {{ $r->metric }}
                      </td>
                  </tr>
                  <tr>
                      <td>
                          <b>Type</b>
                      </td>
                      <td>
                          {{ implode( ' ', $r->type ) }}
                      </td>
                  </tr>
                  @if( isset( $r->bgp->as_path ) )
                      <tr>
                          <td>
                              <b>BGP :: AS Path</b>
                          </td>
                          <td>
                              {{ implode( ' ', $r->bgp->as_path ) }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->next_hop ) )
                      <tr>
                          <td>
                              <b>BGP :: Next Hop</b>
                          </td>
                          <td>
                              {{ $r->bgp->next_hop }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->med ) )
                      <tr>
                          <td>
                              <b>BGP :: MED</b>
                          </td>
                          <td>
                              {{ $r->bgp->med }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->local_pref ) )
                      <tr>
                          <td>
                              <b>BGP :: Local Pref</b>
                          </td>
                          <td>
                              {{ $r->bgp->local_pref }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->atomic_aggr ) )
                      <tr>
                          <td>
                              <b>BGP :: Atomic Aggr</b>
                          </td>
                          <td>
                              {{ $r->bgp->atomic_aggr }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->aggregator ) )
                      <tr>
                          <td>
                              <b>BGP :: Aggregator</b>
                          </td>
                          <td>
                              {{ $r->bgp->aggregator }}
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->communities ) )
                      <tr>
                          <td>
                              <b>BGP :: Communities</b>
                          </td>
                          <td>
                              @foreach( $r->bgp->communities as $c )
                                  <tt>{{ implode(':',$c) }}</tt>
    
                                  @if( $cinfo = BirdHelper::translateBgpCommunity( implode(':',$c) ) )
                                      <span class="badge badge-{{ $cinfo[1] }}">{{ $cinfo[0] }}</span>
                                  @endif
                                  <br>
                              @endforeach
                          </td>
                      </tr>
                  @endif
                  @if( isset( $r->bgp->large_communities ) )
                      <tr>
                          <td>
                              <b>BGP :: Large Communities</b>
                          </td>
                          <td>
                              @foreach( $r->bgp->large_communities as $c )
                                  <tt>{{ implode(':',$c) }}</tt>
    
                                  @if( $lg->router()->asn === $c[0] )
                                      @if( $lcinfo = BirdHelper::translateBgpFilteringLargeCommunity( ':' . $c[1] . ':' . $c[2] ) )
                                          <span class="badge badge-{{ $lcinfo[1] }}">{{ $lcinfo[0] }}</span>
                                      @endif
                                  @endif
    
                                  <br>
                              @endforeach
                          </td>
                      </tr>
                  @endif
              </tbody>
          </table>
        <br><br>
        @endforeach
    @endif
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
@foreach( $map as $m )
set_tag={!! $m['virtualinterfaceid'] !!}       src_mac={!! $m['mac'] !!}
set_tag={!! $m['virtualinterfaceid'] !!}       dst_mac={!! $m['mac'] !!}
@endforeach

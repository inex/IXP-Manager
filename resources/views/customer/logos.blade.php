@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }} / Logos
@endsection

@section( 'page-header-postamble' )
<div class="btn-group btn-group-sm ms-auto" role="group">
    <a target="_blank" class="btn btn-white" href="{{ route( 'logo@logos', [ 'bg' => request('bg') ? 0 : 1 ] ) }}">
        {{ request('bg') ? 'Transparent' : 'Add Background' }}
    </a>
</div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            <div id="customer-logos-display" class="row g-3">
                @foreach( $customers as $cust )
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <a class="card card-body h-100 text-center" href="{{ route( "logo@manage" , [ "id" => $cust->id ] ) }}">
                            <div class="ixp-logo {{ request('bg') ? 'bg-secondary-subtle' : '' }}">
                                <img class="img-fluid ixp-on-light" src="{{ url( 'logos/'.$cust->logo->shardedPath() ) }}" alt="">
                            </div>
                            <hr>
                            <h5>
                                {{ $cust->name }}
                            </h5>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
@extends( 'layouts/ixpv4' )

@php
    $isSuperUser = Auth::check() && Auth::getUser()->isSuperUser();
@endphp

@section( 'page-header-preamble' )
    @if( Auth::check() && $isSuperUser )
        <a href="{{ route( $c->typeAssociate() ? 'customer@associates' : 'customer@details' ) }}">
            {{ $c->typeAssociate() ? 'Associate ' : '' }}{{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
        </a>
    @else
        {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Detail
    @endif

    @if( Auth::check() && $isSuperUser )
        /
        <a href="{{ route( 'customer@overview', [ 'cust' => $c->id ] ) }}">
            {{ $c->name }}
        </a>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            <div class="card card-body bg-light">
                <div class="row">
                    <div class="{{ ViewHelper::logoManagementEnabled() && ( $logo = $c->logo ) ? "col-md-9 col-lg-8" : "col-12" }}">
                        <h3>
                            {{ $c->getFormattedName() }}
                            <span class="small">@include( 'customer/cust-type', [ 'cust' => $c ] )</span>
                        </h3>

                        <p class="mt-2">
                            @if( $c->corpwww )
                                <a href="{!! ViewHelper::attr( $c->corpwww ) !!}" target="_blank">
                                    {{ ViewHelper::nakedUrl( $c->corpwww ) }}
                                </a>
                            @endif

                            <span class="text-secondary">
                                {{ $c->corpwww ? '- joined' : 'Joined' }} {{ \Carbon\Carbon::parse( $c->datejoin )->format('Y') }}
                            </span>
                        </p>

                        @if( !$c->typeAssociate() )
                            <p class="mt-4">
                                @if( $c->in_manrs )
                                    <a href="https://www.manrs.org/" target="_blank" class="text-decoration-none">
                                        <span class="badge rounded-pill border border-success text-success text-uppercase me-2">
                                            MANRS
                                        </span>
                                    </a>
                                @endif

                                @if( $c->peeringpolicy !== \IXP\Models\Customer::PEERING_POLICY_OPEN )
                                    <span class="badge rounded-pill border border-secondary text-secondary text-uppercase me-2">
                                        {{ $c->peeringpolicy }}
                                    </span>
                                @endif
                            </p>
                        @endif
                    </div>

                    @if( ViewHelper::logoManagementEnabled() && ( $logo = $c->logo ) )
                        <div class="col-md-3 col-lg-4 col-12 mt-4 mt-md-0 text-center align-self-center">
                            <img class="img-fluid align-middle ixp-on-light" src="{{ url( 'logos/' . $logo->shardedPath() ) }}">
                        </div>
                    @endif
                </div>
            </div>

            @if( Auth::check() && !$c->typeAssociate() )
                <div class="card mt-4">
                    <div class="card-body">
                        @if( filter_var( $c->peeringemail, FILTER_VALIDATE_EMAIL ) )
                            <div class="row">
                                <div class="col-12 col-md-3 text-center text-md-end">
                                    <span class="fw-bold me-3">Peering&nbsp;Email:</span>
                                </div>
                                <div class="col-12 col-md-9 text-center text-md-start">
                                    <a href="mailto:{!! ViewHelper::attr( $c->peeringemail ) !!}">
                                        {{ $c->peeringemail }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        @php
                            $nocContact = array_filter( [
                                filter_var( $c->nocemail, FILTER_VALIDATE_EMAIL ) ? '<a href="mailto:' . ViewHelper::attr( $c->nocemail ) . '">' . e( $c->nocemail ) . '</a>' : '',
                                e( $c->nocphone && $c->nochours ? "{$c->nocphone} ({$c->nochours})" : ( $c->nocphone ?: $c->nochours ) ),
                                $c->noc24hphone && $c->nocphone !== $c->noc24hphone ? e( $c->noc24hphone ) . ' (24/7)' : '',
                                filter_var( $c->nocwww, FILTER_VALIDATE_URL ) ? '<a href="' . ViewHelper::attr( $c->nocwww ) . '">' . e( $c->nocwww ) . '</a>' : '',
                            ] );
                        @endphp

                        @if( $nocContact )
                            <div class="row">
                                <div class="col-12 col-md-3 text-center text-md-end">
                                    <span class="fw-bold me-3">NOC&nbsp;Contact:</span>
                                </div>
                                <div class="col-12 col-md-9 text-center text-md-start">
                                    {!! implode( ' / ', $nocContact ) !!}
                                </div>
                            </div>
                        @endif

                        @if( strlen( $c->peeringmacro ?? "" ) )
                            <div class="row">
                                <div class="col-12 col-md-3 text-center text-md-end">
                                    <span class="fw-bold me-3">
                                      Peering&nbsp;Macro:
                                    </span>
                                </div>
                                <div class="col-12 col-md-9 text-center text-md-start">
                                    {{ $c->peeringmacro }}

                                    @if( strlen( $c->peeringmacrov6 ?? "" ) && $c->peeringmacrov6 !== $c->peeringmacro )
                                        (IPv6: {{ $c->peeringmacrov6 }})
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="row mt-4">
                @php
                    $countVi = 1;
                @endphp
                @foreach( $c->virtualInterfaces as $vi )
                    @continue( $vi->physicalInterfaces()->connected()->doesntExist()
                        || !$vi->physicalInterfaces()->first()->switchport->typePeering() )
                    <div class="col-12 col-md-6 col-xl-4 mt-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="fw-bold fs-4 mb-2">
                                    @if( $infra = $vi->physicalInterfaces[ 0 ]->switchPort->switcher->infrastructureModel )
                                        {{ $infra->name }}
                                    @else
                                      '<em>Unknown Infrastructure</em>'
                                    @endif

                                    <span class="d-block float-end ms-4 fs-5 fw-semibold">
                                        {{ ViewHelper::scaleBits( $vi->speed() * 1000 * 1000, 0 ) }}
                                    </span>

                                </div>

                                @if( $pi = $vi->physicalInterfaces[ 0 ] )
                                    <p class="text-secondary small">
                                        Location
                                    </p>
                                    <p class="text-secondary">
                                        {{ $pi->switchPort->switcher->cabinet->location->name }}
                                    </p>
                                @endif
                                <br>

                                @if( $vlis = $vi->vlanInterfaces )
                                    @foreach( $vlis as $vli )
                                        @if( $vli->vlan->private )
                                            @continue
                                        @endif

                                        <p class="text-secondary small">
                                            {!! $vi->numberPublicVlans() > 1 ? e( $vli->vlan->name ) : 'IP Addresses' !!}
                                        </p>

                                        <p class="text-secondary">
                                            @if( $vli->ipv6enabled && $vli->ipv6address )
                                                {{ $vli->ipv6address->address }}
                                                <br>
                                            @endif
                                            @if( $vli->ipv4enabled && $vli->ipv4address )
                                                {{ $vli->ipv4address->address }}
                                                <br>
                                            @else
                                                &nbsp;<br>
                                            @endif

                                            @if( !$vli->ipv6enabled )
                                                &nbsp;<br>
                                            @endif
                                        </p>
                                        <br>
                                    @endforeach
                                @endif
                            </div>

                            <div class="card-body flex-grow-0">
                                @if( $vlis )
                                    @foreach( $vlis as $vli )
                                        @if( $vli->vlan->private )
                                            @continue
                                        @endif

                                        @if( !in_array( $c->autsys , $rsasns, true ) )
                                            @if( $vli->rsclient )
                                                <span class="badge rounded-pill border border-success text-success text-uppercase me-2">
                                            @else
                                                <span class="badge rounded-pill border border-danger text-danger text-uppercase me-2">
                                            @endif
                                                Route Server
                                            </span>
                                        @endif

                                        @if( $c->autsys !== 112 )
                                            @if( $vli->as112client )
                                                <span class="badge rounded-pill border border-success text-success text-uppercase me-2">
                                            @else
                                                <span class="badge rounded-pill border border-danger text-danger text-uppercase me-2">
                                            @endif
                                                AS112
                                            </span>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
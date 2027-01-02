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
            <div class="tw:bg-gray-100 shadow-sm tw:p-6">
                <div class="row">
                    <div class="{{ ViewHelper::logoManagementEnabled() && ( $logo = $c->logo ) ? "col-md-9 col-lg-8" : "col-12" }}">
                        <h3>
                            {{ $c->getFormattedName() }}
                            <span class="tw:text-sm">@include( 'customer/cust-type', [ 'cust' => $c ] )</span>
                        </h3>

                        <p class="tw:mt-2">
                            <a href="{!! ViewHelper::attr( $c->corpwww ) !!}" target="_blank">
                                {{ ViewHelper::nakedUrl( $c->corpwww ?? '' ) }}
                            </a>

                            <span class="tw:text-gray-600">
                                - joined {{ \Carbon\Carbon::parse( $c->datejoin )->format('Y') }}
                            </span>
                        </p>

                        @if( !$c->typeAssociate() )
                            <p class="tw:mt-6">
                                @if( $c->in_manrs )
                                    <a href="https://www.manrs.org/" target="_blank" class="tw:hover:no-underline">
                                        <span class="tw:inline-block tw:border-1 tw:border-green-500 tw:p-1 tw:rounded-full tw:text-green-500 tw:font-semibold tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-3">
                                            MANRS
                                        </span>
                                    </a>
                                @endif

                                @if( $c->peeringpolicy !== \IXP\Models\Customer::PEERING_POLICY_OPEN )
                                    <span class="tw:inline-block tw:border-1 tw:border-gray-600 tw:p-1 tw:rounded-full tw:text-gray-600 tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-3">
                                        {{ $c->peeringpolicy }}
                                    </span>
                                @endif
                            </p>
                        @endif
                    </div>

                    @if( ViewHelper::logoManagementEnabled() && ( $logo = $c->logo ) )
                        <div class="col-md-3 col-lg-4 col-12 tw:mt-6 tw:md:mt-0 tw:text-center align-self-center">
                            <img class="img-fluid tw:lg:inline-block tw:align-middle" src="{{ url( 'logos/' . $logo->shardedPath() ) }}">
                        </div>
                    @endif
                </div>
            </div>

            @if( Auth::check() && !$c->typeAssociate() )
                <div class="row tw:mt-6 tw:mx-4">
                    <div class="col-12 tw:border-1 tw:border-grey-light tw:p-4 tw:text-gray-700 ">
                        @if( filter_var( $c->peeringemail, FILTER_VALIDATE_EMAIL ) )
                            <div class="row">
                                <div class="col-12 col-md-3 tw:text-center tw:md:text-right">
                                    <span class="tw:font-bold tw:mr-4">Peering&nbsp;Email:</span>
                                </div>
                                <div class="col-12 col-md-9 tw:text-center tw:md:text-left">
                                    <a href="mailto:{!! ViewHelper::attr( $c->peeringemail ) !!}">
                                        {{ $c->peeringemail }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-12 col-md-3 tw:text-center tw:md:text-right">
                                <span class="tw:font-bold  tw:mr-4">NOC&nbsp;Contact:</span>
                            </div>
                            <div class="col-12 col-md-9 tw:text-center tw:md:text-left">
                                @if( filter_var( $c->nocemail, FILTER_VALIDATE_EMAIL ) )
                                    <a href="mailto:{!! ViewHelper::attr( $c->nocemail ) !!}">
                                        {{ $c->nocemail }}
                                    </a> /
                                @endif

                                {{ $c->nocphone }} ({{ $c->nochours }})

                                @if( $c->noc24hphone && $c->nocphone !== $c->noc24hphone )
                                    / {{ $c->noc24hphone }} (24/7)
                                @endif

                                @if( filter_var( $c->nocwww, FILTER_VALIDATE_URL ) )
                                    / <a href="{!! ViewHelper::attr( $c->nocwww ) !!}">{{ $c->nocwww }}</a>
                                @endif
                            </div>
                        </div>

                        @if( strlen( $c->peeringmacro ?? "" ) )
                            <div class="row">
                                <div class="col-12 col-md-3 tw:text-center tw:md:text-right">
                                    <span class="tw:font-bold tw:mr-4">
                                      Peering&nbsp;Macro:
                                    </span>
                                </div>
                                <div class="col-12 col-md-9 tw:text-center tw:md:text-left">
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

            <div class="row tw:mt-6">
                @php
                    $countVi = 1;
                @endphp
                @foreach( $c->virtualInterfaces as $vi )
                    @continue( $vi->physicalInterfaces()->connected()->doesntExist()
                        || !$vi->physicalInterfaces()->first()->switchport->typePeering() )
                    <div class="col-12 col-md-6 col-xl-4 mt-4">
                        <div class="tw:max-w-sm tw:rounded-sm tw:overflow-hidden tw:shadow-lg">
                            <div class="tw:px-6 tw:py-6">
                                <div class="tw:font-bold tw:text-xl tw:mb-2">
                                    @if( $infra = $vi->physicalInterfaces[ 0 ]->switchPort->switcher->infrastructureModel )
                                        {{ $infra->name }}
                                    @else
                                      '<em>Unknown Infrastructure</em>'
                                    @endif

                                    <span class="tw:block tw:float-right tw:ml-6 tw:text-lg tw:font-semibold">
                                        {{ ViewHelper::scaleBits( $vi->speed() * 1000 * 1000, 0 ) }}
                                    </span>

                                </div>

                                @if( $pi = $vi->physicalInterfaces[ 0 ] )
                                                                        <p class="tw:text-grey-dark tw:text-sm">
                                        Location
                                    </p>
                                    <p class="tw:text-grey-darker tw:text-base">
                                        {{ $pi->switchPort->switcher->cabinet->location->name }}
                                    </p>
                                @endif
                                <br>

                                @if( $vlis = $vi->vlanInterfaces )
                                    @foreach( $vlis as $vli )
                                        @if( $vli->vlan->private )
                                            @continue
                                        @endif

                                        <p class="tw:text-grey-dark tw:text-sm">
                                            {!! $vi->numberPublicVlans() > 1 ? e( $vli->vlan->name ) : 'IP Addresses' !!}
                                        </p>

                                        <p class="tw:text-grey-darker tw:text-base">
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

                            <div class="tw:px-6 tw:pb-8">
                                @if( $vlis )
                                    @foreach( $vlis as $vli )
                                        @if( $vli->vlan->private )
                                            @continue
                                        @endif

                                        @if( !in_array( $c->autsys , $rsasns, true ) )
                                            @if( $vli->rsclient )
                                                <span class="tw:inline-block tw:border-1 tw:border-green-500 tw:p-1 tw:rounded-full tw:text-green-dark  tw:font-semibold tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-2">
                                            @else
                                                <span class="tw:inline-block tw:border-1 tw:border-red-lighter tw:p-1 tw:rounded-full tw:text-red-lighter tw:font-semibold tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-2">
                                            @endif
                                                Route Server
                                            </span>
                                        @endif

                                        @if( $c->autsys !== 112 )
                                            @if( $vli->as112client )
                                                <span class="tw:inline-block tw:border-1 tw:border-green-500 tw:p-1 tw:rounded-full tw:text-green-dark  tw:font-semibold tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-2">
                                            @else
                                                <span class="tw:inline-block tw:border-1 tw:border-red-lighter tw:p-1 tw:rounded-full tw:text-red-lighter tw:font-semibold tw:uppercase tw:text-sm tw:px-3 tw:py-1 tw:mr-2">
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
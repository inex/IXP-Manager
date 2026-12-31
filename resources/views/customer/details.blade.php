@extends( 'layouts/ixpv4' )

@php
    $userCheck = Auth::check();
@endphp

@section( 'page-header-preamble' )
    {{ $associates ? 'Associate' : '' }} {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}@endsection

@section( 'content' )
    <div class="row">
        <div class="col-12">
            {!! AlertContainer::html() !!}

            <table id='customer-list' class="table table-hover ixpm-table">
                <thead class="table-light">
                    <tr>
                        <th>
                            {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                        </th>
                        <th class="tw:hidden tw:md:table-cell">
                            Joined
                        </th>

                        @if( !$associates )
                            <th class="tw:text-right">
                                ASN
                            </th>
                            @if( Auth::check() )
                                <th class="hidden tw:lg:table-cell">
                                    Peering Email
                                </th>
                            @endif
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach( $custs as $c )
                                                <tr>
                            <td>
                                <a href="{{ route ( 'customer@detail' , [ 'cust' => $c->id ] ) }}">
                                    {{ $c->name }}
                                </a>

                                @if( !$associates )
                                    @if( $c->peeringpolicy !== \IXP\Models\Customer::PEERING_POLICY_OPEN )
                                        <span class="tw:hidden tw:lg:inline tw:border-1 tw:p-1 tw:rounded-full tw:float-right tw:text-grey-dark tw:uppercase tw:text-xs">
                                            {{ $c->peeringpolicy }}
                                        </span>
                                    @endif

                                    @if( $c->in_manrs )
                                        <a href="https://www.manrs.org/" target="_blank" class="hover:no-underline">
                                            <span class="tw:hidden tw:md:inline tw:border-1 tw:border-green-500 tw:p-1 tw:rounded-full tw:text-green-500 tw:uppercase tw:text-xs tw:mx-3">
                                                MANRS
                                            </span>
                                        </a>
                                    @endif
                                @endif
                            </td>

                            <td class="tw:font-mono tw:hidden tw:md:table-cell">
                                {{ \Carbon\Carbon::parse( $c->datejoin )->format( 'Y-m-d' ) }}
                            </td>

                            @if( !$associates )
                                <td class="tw:font-mono tw:text-right">
                                    @if( $c->in_peeringdb )
                                        @if( Auth::check() )
                                            {!! ViewHelper::asNumber( $c->autsys, false ) !!}
                                        @else
                                            <a href="https://www.peeringdb.com/asn/{{ $c->autsys }}" target="_peeringdb">
                                                {{ $c->autsys }}
                                            </a>
                                        @endif
                                    @else
                                        {{ $c->autsys }}
                                    @endif
                                </td>

                                @if( Auth::check() )
                                    <td  class="hidden tw:lg:table-cell">
                                        <a href="mailto:{!! ViewHelper::attr( $c->peeringemail ) !!}">
                                            {{ $c->peeringemail }}
                                        </a>
                                    </td>
                                @endif
                            @endif
                        </tr>
                    @endforeach
                <tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    <script type="module">
        $(document).ready( function() {
            $( '#customer-list' ).dataTable( {
                stateSave: true,
                stateDuration : DATATABLE_STATE_DURATION,
                responsive: false,
                "iDisplayLength": 100
            }).show();
        });
    </script>
@endsection
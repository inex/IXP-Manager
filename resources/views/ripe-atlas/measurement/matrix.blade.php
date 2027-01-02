@extends( 'layouts/ixpv4' )

@section( 'headers' )
    <style>
        .highlight {
            background-color: #dae1e7 !important;
        }

        .highlight2 {
            opacity: 0.8;
        }
    </style>
@endsection

@section( 'page-header-preamble' )
    Ripe Atlas :: Measurements :: Matrix
@endsection

@section( 'content' )

    <div class="row">
        <div class="col-sm-12">
            <table id="table-am" class="collapse hover-highlight table-bordered atlas-matrix">
                <thead>
                <tr>
                    <th class="border-right-0 pl-2">
                        {{ ucfirst( config( 'ixp_fe.lang.customer.many' ) ) }}
                    </th>
                    <th class="border-left-0">

                    </th>
                    @foreach( $custs as $c )
                                                <th id="" class="th-hover cell-hover cell-y-{{ $c->autsys }} cell-hover-{{ $c->autsys }} tw:leading-tight tw:text-sm tw:text-center" data-cust-asn="{{ $c->autsys }}">
                            @php
                                $asn = sprintf( $asnStringFormat, $c->autsys );
                            @endphp
                            @php
                                $len = strlen( $asn );
                            @endphp
                            @for( $pos = 0; $pos <= $len; $pos++ )
                                {{ \Illuminate\Support\Str::limit( $asn ,1 ,'' ) }}
                                @if( $pos < $len )
                                    <br />
                                @endif
                                @php
                                    $asn = substr( $asn, 1 );
                                @endphp
                            @endfor
                        </th>
                    @endforeach
                </tr>
                </thead>
                <tbody id="" class="">
                @foreach( $custs as $custSource )
                    <tr class="atlas-matrix-tr">

                        <td id="" class="tw:p-0  tw:whitespace-no-wrap pl-2 pr-2 cell-x-{{ $custSource->autsys }} cell-hover border-right-0 cell-hover-{{ $custSource->autsys }}" data-cust-asn="{{ $custSource->autsys }}">
                            {{ $custSource[ "abbreviatedName" ] }}
                        </td>

                        <td class="tw:p-0 tw:whitespace-no-wrap text-right cell-x-{{ $custSource->autsys }} border-left-0 border-left-0 cell-hover cell-hover-{{ $custSource->autsys }} pr-2" data-cust-asn="{{ $custSource->autsys }}">
                            {{ $custSource->autsys }}
                        </td>

                        @foreach( $custs as $custDest )

                            <td class="tw:p-0 tw:w-6 tw:whitespace-no-wrap atlas-matrix-td td-hover td-x-{{ $custSource->autsys }} td-y-{{ $custDest->autsys }}
                                @if( $custSource->id !== $custDest->id )
                                    bg-primary
                                @else
                                    bg-white
                                @endif
                                " data-asn-x="{{ $custSource->autsys }}" data-asn-y="{{ $custDest->autsys }}" >
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section( 'scripts' )
    @include( 'ripe-atlas/measurement/js/matrix' )
@endsection
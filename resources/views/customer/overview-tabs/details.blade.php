@php
    $rdetails = $c->companyRegisteredDetail; /** @var \IXP\Models\CompanyRegisteredDetail $rdetails */
@endphp

<div class="d-flex row">
    <div class="col-md-6">
        <div class="tw:rounded-sm tw:p-4 tw:shadow-md tw:border-1 tw:border-grey-light">
            <header class="tw:pb-2 tw:pl-2 d-flex tw:border-b-1 tw:border-gray-300">
                <div class="mr-auto">
                    <h3>
                        Registration Details
                    </h3>
                </div>
                @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\CompanyRegisteredDetail::class, 'logSubject') )
                    <div>
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-white btn-sm" href="{{ route( 'customer@billing-registration' , [ 'cust' => $c->id ] ) }}">
                                <i class="fa fa-pencil"></i>
                            </a>
                            <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'CompanyRegisteredDetail' , 'model_id' => $rdetails->id ] ) }}">
                                View logs
                            </a>
                        </div>
                    </div>
                @endif
            </header>
            <table class="table ">
                <tr>
                    <th>
                        Registered Name
                    </th>
                    <td>
                        {{ $rdetails->registeredName }}
                    </td>
                </tr>
                <tr>
                    <th>
                        Company Number
                    </th>
                    <td>
                        {{ $rdetails->companyNumber }}
                    </td>
                </tr>
                <tr>
                    <th>
                        Jurisdiction
                    </th>
                    <td>
                        {{ $rdetails->jurisdiction }}
                    </td>
                </tr>
                <tr>
                    <th>
                        Address
                    </th>
                    <td>
                        @if( $rdetails->address1 ){{ $rdetails->address1 }}<br/>@endif
                        @if( $rdetails->address2 ){{ $rdetails->address2 }}<br/>@endif
                        @if( $rdetails->address3 ){{ $rdetails->address3 }}<br/>@endif
                        @if( $rdetails->townCity ){{ $rdetails->townCity }}<br/>@endif
                        @if( $rdetails->postcode ){{ $rdetails->postcode }}@endif
                    </td>
                </tr>
                <tr>
                    <th>
                        Country
                    </th>
                    <td>
                        {{ $rdetails->country ? array_column( Countries::getList(), 'name', 'iso_3166_2')[ $rdetails->country ] : null }}
                    </td>
                </tr>
            </table>
        </div>

        @if( $rdetails->notes )
            <div class="tw:mt-8 tw:rounded-sm tw:p-4 tw:shadow-md tw:border-1 tw:border-grey-light">
                <header class="tw:pb-2 tw:pl-2 tw:flex tw:border-b-1 tw:border-gray-300">
                    <div class="mr-auto">
                        <h3>
                            Registration Details - Notes
                        </h3>
                    </div>
                </header>

                <br>

                {!! clean( @\parsedown( $rdetails->notes ) ) !!}
            </div>
        @endif

    </div>

    <div class="col-md-6">
        @if( ViewHelper::isBilledByIXP( $c ) )
            @php
                $bdetails = $c->companyBillingDetail /** @var $bdetails \IXP\Models\CompanyBillingDetail  */;
            @endphp

            <div class="tw:rounded-sm tw:p-4 tw:shadow-md tw:border-1 tw:border-grey-light">
                <header class="tw:pb-2 tw:pl-2 tw:flex tw:border-b-1 tw:border-gray-300">
                    <div class="mr-auto">
                        <h3>
                            Billing Details
                        </h3>
                    </div>
                    @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( \IXP\Models\CompanyBillingDetail::class, 'logSubject') )
                        <div>
                            <div class="btn-group btn-group-sm">
                                <a class="btn btn-white btn-sm" href="{{ route( 'customer@billing-registration' , [ 'cust' => $c->id ] ) }}">
                                    <i class="fa fa-pencil"></i>
                                </a>
                                <a class="btn btn-white btn-sm" href="{{ route( 'log@list', [ 'model' => 'CompanyBillingDetail' , 'model_id' => $bdetails->id ] ) }}">
                                    View logs
                                </a>
                            </div>
                        </div>
                    @endif
                </header>
                <table class="table">
                    <tr>
                        <th>
                            Contact Name
                        </th>
                        <td>
                            {{ $bdetails->billingContactName }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            VAT Number
                        </th>
                        <td>
                            {{ $bdetails->vatNumber }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            VAT Rate
                        </th>
                        <td>
                            {{ $bdetails->vatRate }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Billing Period
                        </th>
                        <td>
                            {{ \IXP\Models\CompanyBillingDetail::$BILLING_FREQUENCIES[ $bdetails->billingFrequency ] ?? null }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            E-Mail
                        </th>
                        <td>
                            {{ $bdetails->billingEmail }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Address
                        </th>
                        <td>
                            @if( $bdetails->billingAddress1 ) {{ $bdetails->billingAddress1 }}<br/>@endif
                            @if( $bdetails->billingAddress2 ) {{ $bdetails->billingAddress2 }}<br/>@endif
                            @if( $bdetails->billingAddress3 ) {{ $bdetails->billingAddress3 }}<br/>@endif
                            @if( $bdetails->billingTownCity ) {{ $bdetails->billingTownCity }}<br/>@endif
                            @if( $bdetails->billingPostcode ) {{ $bdetails->billingPostcode }}@endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Country
                        </th>
                        <td>
                            {{ $bdetails->billingCountry ? array_column( Countries::getList(), 'name', 'iso_3166_2')[ $bdetails->billingCountry ] : null }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Phone
                        </th>
                        <td>
                            {{ $bdetails->billingTelephone }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            P/O Required
                        </th>
                        <td>
                            {!! $bdetails->purchaseOrderRequired ? '<i class="fa fa-check"></i>' : '<i class="fa fa-times"></i>' !!}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            P/O Number
                        </th>
                        <td>
                            {{ $bdetails->purchaseOrderNumber }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Invoice Method
                        </th>
                        <td>
                            {{ \IXP\Models\CompanyBillingDetail::$INVOICE_METHODS[ $bdetails->invoiceMethod ] ?? null }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Invoice E-Mail
                        </th>
                        <td>
                            {{ $bdetails->invoiceEmail }}
                        </td>
                    </tr>
                </table>
            </div>

            @if( $bdetails->notes )
                <div class="tw:mt-8 tw:rounded-sm tw:p-4 tw:shadow-md tw:border-1 tw:border-grey-light">
                    <header class="tw:pb-2 tw:pl-2 tw:flex tw:border-b-1 tw:border-gray-300">
                        <div class="mr-auto">
                            <h3>
                                Billing Details - Notes
                            </h3>
                        </div>
                    </header>

                    <br>

                    {!! clean ( @\parsedown( $bdetails->notes ) ) !!}
                </div>
            @endif

        @endif
    </div>
</div>
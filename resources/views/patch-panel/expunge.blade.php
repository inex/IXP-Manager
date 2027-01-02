@extends( 'layouts/ixpv4' )

@section( 'title' )
    <a href="{{ route( 'patch-panel@list' ) }}">Patch Panels</a>
@endsection

@section( 'page-header-preamble' )
    Patch Panels
    /
    Expunge: {{ $pp->name }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn btn-white" href="{{ route('patch-panel@list' ) }}" title="Patch panel list">
            <i class="fa fa-table-list"></i>
        </a>
        @if( $pp )
            <a class="btn btn-white" href="{{ route('patch-panel@view', [ "pp" => $pp->id ] ) }}" title="Patch panel list">
                <i class="fa fa-eye"></i>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-sm-12">
            @if( $pp )
                <div class="alert alert-danger" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="text-center">
                            <i class="fa fa-triangle-exclamation fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            Expunging a patch panel will <strong>delete all ports, historical records, notes and attachments</strong> associated with it.
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body">

                    {!! Former::open()
                            ->method( 'POST' )
                            ->action( route( 'patch-panel@do-expunge', [ 'pp' => $pp->id  ] ) )
                            ->customInputWidthClass( 'col-lg-4 col-md-6 col-sm-6' )
                            ->customLabelWidthClass( 'col-sm-4 col-md-4 col-lg-3' )
                            ->actionButtonsCustomClass( "grey-box") !!}

                    <h3>The patch panel you are going to delete has:</h3>

                    <ul>
                        <li> {{ $numPorts }} ports. </li>
                        <li> {{ $numFiles }} associated files. </li>
                        <li> {{ $numHistories }} historical records. </li>
                        <li> {{ $numHistoryFiles }} historical files. </li>
                    </ul>

                    {!! Former::actions(
                        Former::primary_submit( 'Expunge' )->class( "mb-2 mb-sm-0" ),
                        Former::secondary_link( 'Cancel' )->href(  route( 'patch-panel@list-inactive' ) )->class( "mb-2 mb-sm-0" ),
                    ) !!}

                    {!! Former::close() !!}
                </div>
            </div>
        </div>
    </div>

@endsection

@section( 'scripts' )
    @include( 'patch-panel/js/edit' )
@endsection
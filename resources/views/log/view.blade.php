@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Logs/View
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        <a id="e2f-list-a" class="btn btn-white" href="{{ route('log@list') }}">
            <span class="fa fa-table-list"></span>
        </a>
    </div>
@endsection

@section( 'content' )
    <div class="card">
        <div class="card-header">
            <b>
                Details
            </b>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <table class="table_view_info">
                        <tbody>
                            <tr>
                                <td>
                                    <b>Model</b>
                                </td>
                                <td>
                                    {{ $log->model }}
                                </td>
                            </tr>
                        <tr>
                            <td>
                                <b>UID</b>
                            </td>
                            <td>
                                {{ $log->model_id }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>Action</b>
                            </td>
                            <td>
                                {{ $log->action }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>User</b>
                            </td>
                            <td>
                                <a href="{{ route( 'user@view', [ 'u' => $log->user_id ] ) }}">
                                    {{ $log->user->username }}
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>Created</b>
                            </td>
                            <td>
                                {{ $log->created_at }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>Message</b>
                            </td>
                            <td>
                                {{ $log->message }}
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <b>Models</b>
                            </td>
                            <td>
                                @php
                                    $new        = $log->models[ 'new' ];
                                    $old        = $log->models[ 'old' ];
                                    $changed    = $log->models[ 'changed' ];
                                @endphp
                                <table class="table table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th>
                                                Field
                                            </th>
                                            @if( $new )
                                                <th>
                                                    New
                                                </th>
                                            @endif
                                            @if( $old )
                                                <th>
                                                    Old
                                                </th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @php
                                        $keys = $new ? array_keys( $new ) : array_keys( $old );
                                    @endphp

                                        @foreach( $keys as $key )
                                            <tr>
                                                <td>
                                                    <b>
                                                        {{ $key }}
                                                    </b>
                                                </td>
                                                @if( $new )
                                                    <td class="{{ isset( $changed[ $key ] ) ? 'bg-warning-subtle': '' }} ">
                                                        {{ $new[ $key ] }}
                                                    </td>
                                                @endif
                                                @if( $old )
                                                    <td>
                                                        @if( !is_array( $old[ $key ] ) )
                                                            {{ $old[ $key ] }}
                                                        @else
                                                            {!! json_encode($old[ $key ], JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_THROW_ON_ERROR) !!}
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    Logs
@endsection

@section( 'content' )
    <div>
        <div id="filter-row" class="ixp-filters">
            {!! Former::vertical_open()->method( 'get' )
                ->id( 'form' )
                ->action( route( 'log@list' ) ) !!}

            {!! Former::text( 'model_id' )
                ->label( '' )
                ->placeholder( 'Model ID' ) !!}

            {!! Former::text( 'created_at' )
                ->label( '' )
                ->placeholder( 'yyyy-mm-dd hh' ) !!}

            {!! Former::select( 'model' )
                ->label( '' )
                ->fromQuery( $models, fn ($row) => e( $row->model ) )
                ->placeholder( 'Model' ) !!}

            {!! Former::select( 'user' )
                ->label( '' )
                ->fromQuery( $users, fn ($row) => e( $row->username ) )
                ->placeholder( 'User' ) !!}

            {!! Former::select( 'action' )
                ->label( '' )
                ->fromQuery( \IXP\Models\Log::$ACTIONS )
                ->placeholder( 'Action' ) !!}

            {!! Former::primary_submit( 'Search' )->id( 'btn-submit' ) !!}
            {!! Former::secondary_link( 'Reset' )->href( route( 'log@list' ) ) !!}

            {!! Former::close() !!}
        </div>
        <div class="table-responsive">
        <table id='log-list' class="table table-striped" width="100%">
            <thead class="table-light">
                <tr>
                    <th>
                        Model
                    </th>
                    <th>
                        UID
                    </th>
                    <th>
                        Action
                    </th>
                    <th>
                        User
                    </th>
                    <th>
                        Timestamp
                    </th>
                    <th>
                        Action
                    </th>
                </tr>
            <thead>
            <tbody>
                @foreach( $logs as $log )
                                        <tr>
                        <td>
                            {{ $log->model }}
                        </td>
                        <td>
                            {{ $log->model_id }}
                        </td>
                        <td>
                            {{ $log->action }}
                        </td>
                        <td>
                            @if( $log->user_id )
                                <a href="{{ route( 'user@view', [ 'u' => $log->user_id ] ) }}">
                                    {{ $log->username }}
                                </a>
                            @else
                                    {{ $log->username }}
                            @endif
                        </td>
                        <td>
                            {{ $log->created_at }}
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                <a class="btn btn-white" href="{{ route( 'log@view' , [ 'log' =>  $log->id ] ) }}" title="Preview">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach

                @if( $logs->isEmpty() )
                    <tr>
                        <td colspan="6" class="text-center">
                            No matching records found
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
        </div>
        {!! $logs->onEachSide(0)->links() !!}
    </div>
@endsection
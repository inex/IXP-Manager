@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
{{ $feParams->pagetitle }}
    /
    View {{ $feParams->titleSingular }}@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm" role="group">
        @if( isset( $feParams->documentation ) && $feParams->documentation )
            <a  target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
                Documentation
            </a>
        @endif

        <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@list') }}">
            <span class="fa fa-table-list"></span>
        </a>

        @if( !isset( $feParams->readonly ) || !$feParams->readonly )
            @if( !isset( $feParams->disableEdit ) || !$feParams->disableEdit )
                <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $data[ 'item' ][ 'id' ] ]) }}">
                    <span class="fa fa-pencil"></span>
                </a>
            @endif
            <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create') }}">
                <span class="fa fa-plus"></span>
            </a>
        @endif
    </div>
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}

            @if( $data[ 'view' ]['viewPreamble'] )
                @include( $data[ 'view' ]['viewPreamble'] )
            @endif

            <div class="card">
                <div class="card-header">
                    Details for {{ $feParams->titleSingular }} {{ !isset( $data[ 'item' ]['id'] ) ?: '(DB ID: ' . $data[ 'item' ]['id'] . ')' }}
                    @if( !config( 'ixp_fe.frontend.disabled.logs' ) && method_exists( $feParams->model, 'logSubject' ) && Auth::check() && Auth::user()->isSuperUser() )
                        <a class="btn btn-white btn-sm float-end" href="{{ route( 'log@list', [ 'model' => explode( "IXP\\Models\\", $feParams->model )[1], 'model_id' => $data[ 'item' ]['id'] ] ) }}">
                            View logs
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    <table class="table_view_info">
                        @if( $data[ 'view' ]['viewRowOverride'] )
                            @include( $data[ 'view' ]['viewRowOverride'], [ 'row' => $data ] )
                        @else
                            @if( isset( $feParams->viewColumns ) )
                                @foreach( $feParams->viewColumns as $col => $cconf )
                                    @if( !is_array( $cconf ) || !isset( $cconf[ 'display'] ) || $cconf[ 'display'] )
                                        @if( !isset( $cconf[ 'hideIfFieldTrue'] ) || !$data[ 'item' ][ $cconf[ 'hideIfFieldTrue'] ] )
                                            <tr>
                                                <th style="width:20%">
                                                    @if( !is_array( $cconf ) )
                                                        {{ $cconf }}
                                                    @else
                                                        {{ $cconf[ 'title' ] }}
                                                    @endif
                                                </th>
                                                <td>
                                                    @if( !is_array( $cconf ) )

                                                        @if( $data[ 'item' ][ $col ] )
                                                            {{ $data[ 'item' ][ $col ] }}
                                                        @endif

                                                    @elseif( isset( $cconf[ 'type' ] ) )

                                                        @if( $cconf[ 'type'] === $data[ 'col_types' ][ 'HAS_ONE'] )
                                                            @php
                                                                $nameIdParam = '';
                                                            @endphp

                                                            @if( isset( $cconf['nameIdParam'] ) )
                                                                @php
                                                                    $nameIdParam = $cconf['nameIdParam'].'/';
                                                                @endphp
                                                            @endif

                                                            @php
                                                                $params = '/' . $nameIdParam . $data[ 'item' ][ $cconf['idField'] ];
                                                            @endphp

                                                            @if( isset( $cconf['nameIdOptionalParam'] ) )
                                                                @php
                                                                    $params = '?' . $cconf['nameIdOptionalParam'] . '=' . urlencode($data[ 'item' ][ $cconf['idField'] ]);
                                                                @endphp
                                                            @endif

                                                            @if( isset( $cconf['route'] ) )

                                                                <a href="{{ route( $cconf[ 'route'], $data[ 'item' ][ $cconf['idField'] ] ) }}">
                                                                    {{ $data[ 'item' ][$col] }}
                                                                </a>

                                                            @else

                                                                <a href="{{ url( $cconf[ 'controller'] . '/' . $cconf[ 'action'] . $params ) }}">
                                                                    {{ $data[ 'item' ][$col] }}
                                                                </a>

                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'XLATE'] )

                                                            @if( isset($cconf[ 'xlator'][ $data[ 'item' ][ $col ] ]) )
                                                                {{ $cconf[ 'xlator' ][ $data[ 'item' ][ $col] ] }}
                                                            @else
                                                                {{ $data[ 'item' ][ $col ] }}
                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'DATETIME'] )

                                                            @if( $data[ 'item' ][ $col ] )
                                                                {{ Carbon\Carbon::create( $data[ 'item' ][ $col ] )->format( 'Y-m-d H:i:s' ) }}
                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'DATE'] )

                                                            @if( $data[ 'item' ][ $col ] instanceof \DateTime )
                                                                {{ $data[ 'item' ][ $col ]->format( 'Y-m-d' ) }}
                                                            @elseif( $data[ 'item' ][ $col ] )
                                                                {{ date('Y-m-d', strtotime( $data[ 'item' ][ $col ] ) ) }}
                                                            @endif

                                                        @elseif( $cconf[ 'type' ] ===  $data[ 'col_types' ][ 'TIME'] )

                                                            @if( $data[ 'item' ][ $col ] )
                                                                {{ $data[ 'item' ][ $col ]->format( 'H:i:s' ) }}

                                                            @endif

                                                        @elseif( $cconf[ 'type' ] ===  $data[ 'col_types' ][ 'REPLACE'] )

                                                            @if( $data[ 'item' ][ $col ] )
                                                                {!! str_replace( '%%COL%%', e( $data[ 'item' ][ $col ] ) , $cconf[ 'subject' ] ) !!}
                                                            @endif

                                                        @elseif( $cconf[ 'type' ] ===  $data[ 'col_types' ][ 'YES_NO'] )

                                                            {!! $data[ 'item' ][ $col ] ? "<label class='badge text-bg-success'>Yes</label>" : "<label class='badge text-bg-danger'>No</label>" !!}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'INVERSE_YES_NO'] )

                                                            {!! !$data[ 'item' ][ $col ] ? "<label class='badge text-bg-success'>Yes</label>" : "<label class='badge text-bg-danger'>No</label>" !!}

                                                        @elseif( $cconf[ 'type' ] ===  $data[ 'col_types' ][ 'YES_NO_NULL'] )

                                                            {!! $data[ 'item' ][ $col ] === null ? 'Unknown' : ( $data[ 'item' ][ $col ] ? "<label class='badge text-bg-success'>Yes</label>" : "<label class='badge text-bg-danger'>No</label>" ) !!}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'SCRIPT'] )

                                                            @include( $cconf['script'], [ 'row' => $data['item'], 'col' => $col ] )

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'PARSDOWN'] )

                                                            {!! clean( @\parsedown( $data[ 'item' ][ $col ] ) ) !!}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'CONST'] )

                                                            @if( isset( $cconf[ 'const' ][ $data[ 'item' ][ $col ] ] ) )

                                                                {{ $cconf[ 'const' ][ $data[ 'item' ][ $col ] ] }}

                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'LABEL'] )

                                                            @if( isset( $data[ 'item' ][ $col ] ) )

                                                                @if( isset( $cconf[ 'explode'] ) )

                                                                    @if( strpos( $data[ 'item' ][ $col ], $cconf[ 'explode' ][ 'delimiter' ] ) !== false )

                                                                        @php
                                                                            $exploded = explode( $cconf[ 'explode' ][ 'delimiter' ] , $data[ 'item' ][ $col ] );
                                                                        @endphp

                                                                        @foreach( $exploded as $explode )

                                                                            <span class="badge text-bg-success">{{ $explode }} </span>{!! $cconf[ 'explode' ][ 'replace' ] !!}

                                                                        @endforeach

                                                                    @else

                                                                        <span class="badge text-bg-success">{{ $data[ 'item' ][ $col ] }}</span>

                                                                    @endif

                                                                @elseif( isset( $cconf[ 'array'] ) )

                                                                    @foreach( $data[ 'item' ][ $col ] as $item )

                                                                        @if( isset( $cconf[ 'array' ][ 'index' ] ) )
                                                                            <span class="badge text-bg-success">{{ $item[ $cconf[ 'array' ][ 'index' ] ] }} </span>{!! $cconf[ 'array' ][ 'replace' ] !!}

                                                                        @elseif( isset( $cconf[ 'array' ][ 'array_index' ] ) )
                                                                            <span class="badge text-bg-success">
                                                                                @foreach( $cconf[ 'array' ][ 'array_index' ] as $index )
                                                                                    {{ $item[ $index ] }}
                                                                                @endforeach
                                                                            </span>{!! $cconf[ 'array' ][ 'replace' ] !!}
                                                                        @else
                                                                            <span class="badge text-bg-success">{{ $item }} </span>{!! $cconf[ 'array' ][ 'replace' ] !!}
                                                                        @endif

                                                                    @endforeach

                                                                @else

                                                                    <span class="badge text-bg-success">{{ $data[ 'item' ][ $col ] }}</span>

                                                                @endif

                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'ARRAY'] )

                                                            {{ $cconf[ 'source' ][ $data[ 'item' ][ $col] ] ?? $data[ 'item' ][ $col] }}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'INTEGER'] )

                                                            {{ (int)$data[ 'item' ][ $col] }}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'LIMIT'] )

                                                            {{ Str::limit( $data[ 'item' ][ $col ], $cconf[ 'limitTo'] ) }}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'TEXT'] )

                                                            {{ $data[ 'item' ][ $col ] }}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'COUNTRY'] )

                                                            @if( e( $data[ 'item' ][ $col ] ) )
                                                                {!! array_column( Countries::getList(), 'name', 'iso_3166_2' )[ e( $data[ 'item' ][ $col ] ) ] !!}
                                                            @endif

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'WHO_IS_PREFIX' ] )

                                                            {!! ViewHelper::whoisPrefix( e( $data[ 'item' ][ $col ] ), false ) !!}

                                                        @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'JSON'] )
                                                            @if( $data[ 'item' ][ $col ] !== null )
                                                                <a class="{{ $cconf[ "displayAs" ] !== 'btn' ?: 'btn btn-white' }} json-view" href="#" data-type="{{ $cconf[ "valueFrom"] }}" data-value='{!! $cconf[ "valueFrom"] === 'DB' ? e( $data[ 'item' ][ $col ] ) : str_replace( '%%COL%%', e( $data[ 'item' ][ $col ] ), $cconf[ 'value' ] ) !!}'>
                                                                    {!! $cconf[ "displayAs" ] === 'btn' ? 'View Json' : e( $data[ 'item' ][ $col ] ) !!}
                                                                </a>
                                                            @endif

                                                        @else

                                                            Type?

                                                        @endif

                                                    @else
                                                        {{ $data[ 'item' ][ $col ] }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endif
                                @endforeach
                            @endif
                        @endif
                    </table>
                </div>
            </div>
            @if( $data[ 'view' ]['viewPostamble'] )
                @include( $data[ 'view' ]['viewPostamble'] )
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @if( $data[ 'view' ][ 'viewScript' ] )
        @include( $data[ 'view' ][ 'viewScript' ] )
    @endif

    @if( isset( $data[ 'view' ][ 'common' ] ) )
        @include( $data[ 'view' ][ 'common' ] )
    @endif
@endsection
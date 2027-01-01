@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
        @if( isset( $feParams->pagetitle ) )
            {{ $feParams->pagetitle }}
        @endif

        @if( isset( $feParams->pagetitlepostamble ) )
            {{ $feParams->pagetitlepostamble }}
        @endif
@endsection

@section( 'page-header-postamble' )
    @if( $data[ 'view' ]['pageHeaderPreamble'] )
        @include( $data[ 'view' ]['pageHeaderPreamble'] )
    @else
        <div class="btn-group btn-group-sm ms-auto" role="group">
            @if( isset( $feParams->documentation ) && $feParams->documentation )
                <a target="_blank" class="btn btn-white" href="{{ $feParams->documentation }}">
                    Documentation
                </a>
            @endif

            @if( !isset( $feParams->readonly ) || !$feParams->readonly )
                <a class="btn btn-white" href="{{ route($feParams->route_prefix.'@create') }}">
                    <i class="fa fa-plus"></i>
                </a>
            @endif
        </div>
    @endif
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-lg-12">
            {!! AlertContainer::html() !!}

            @if( $data[ 'view' ]['listPreamble'] )
                @include( $data[ 'view' ]['listPreamble'] )
            @endif

            @if( !count( $data[ 'rows' ] ) )
                @if( $data[ 'view' ]['listEmptyMessage'] )
                    @include( $data[ 'view' ]['listEmptyMessage'] )
                @else
                    <div class="alert alert-info" role="alert">
                        <div class="d-flex align-items-center">
                            <div class="text-center">
                                <i class="fa fa-info-circle fa-2x"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <b>No {{ $feParams->nameSingular }} exists.</b>
                                @if( !isset( $feParams->readonly ) || !$feParams->readonly )
                                    <a class="btn btn-white ms-2" href="{{ $feParams->addRoute ?? route($feParams->route_prefix.'@create') }}">Create one...</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            @else

                @php
                    // the first column is sorted unless another is asked for
                    $shown = array_keys( array_filter( $feParams->listColumns, fn( $cconf ) => !is_array( $cconf ) || ( $cconf[ 'display' ] ?? true ) ) );
                    $order = isset( $feParams->listOrderBy ) ? array_search( $feParams->listOrderBy, $shown, true ) : false;
                @endphp
                <table id="table-list" class="table collapse table-striped" width="100%" data-ixp-list
                    data-order="{{ json_encode( [ $order === false ? [ 0, 'asc' ] : [ $order, strtolower( $feParams->listOrderByDir ?? 'asc' ) === 'desc' ? 'desc' : 'asc' ] ] ) }}">
                    @if( $data[ 'view' ]['listHeadOverride'] )
                        @include( $data[ 'view' ]['listHeadOverride'] )
                    @else
                        <thead class="table-light">
                            <tr>
                                @foreach( $feParams->listColumns as $col => $cconf )

                                    @if( !is_array( $cconf ) || !isset( $cconf[ 'display'] ) ||  $cconf[ 'display'] )
                                        <th>
                                            @if( is_array( $cconf ) )
                                                {{ $cconf[ 'title' ] }}
                                            @else
                                                {{ $cconf }}
                                            @endif
                                        </th>
                                    @endif

                                @endforeach
                                @if( !isset( $feParams->hideactioncolumn ) || !$feParams->hideactioncolumn )
                                    <th data-orderable="false" data-searchable="false">
                                        Actions
                                    </th> <!-- actions column -->
                                @endif
                            </tr>
                        </thead>
                    @endif
                    <tbody>
                        @foreach( $data[ 'rows' ] as $idx => $row )
                            @if( $data[ 'view' ]['listRowOverride'] )
                                @include( $data[ 'view' ]['listRowOverride'], [ 'row' => $row ] )
                            @else
                                <tr>
                                    @foreach( $feParams->listColumns as $col => $cconf )
                                        @if( !is_array( $cconf ) )
                                            <td>
                                                {{ $row[ $col ] }}
                                            </td>
                                        @elseif( !isset( $cconf[ 'display'] ) || $cconf[ 'display'] )
                                            <td
                                                @if( isset( $cconf[ 'data-sort'] ) )
                                                     data-order="{{ $row[ $cconf[ 'data-sort'] ] }}"
                                                @endif
                                            >
                                                @if( isset( $cconf[ 'type'] ) )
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
                                                            $params = '/' . $nameIdParam . $row[ $cconf['idField'] ];
                                                        @endphp

                                                        @if( isset( $cconf['nameIdOptionalParam'] ) )
                                                            @php
                                                                $params = '?' . $cconf['nameIdOptionalParam'] . '=' . urlencode($row[ $cconf['idField'] ]);
                                                            @endphp
                                                        @endif
                            
                                                        @if( isset( $cconf['route'] ) )

                                                            <a href="{{ route( $cconf[ 'route'], $row[ $cconf['idField'] ] ) }}">
                                                                {{ $row[$col] }}
                                                            </a>
                                                        
                                                        @else

                                                            <a href="{{ url( $cconf[ 'controller'] . '/' . $cconf[ 'action'] . $params ) }}">
                                                                {{ $row[$col] }}
                                                            </a>
                            
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'XLATE'] )

                                                        @if( isset($cconf[ 'xlator'][ $row[ $col ] ] ) )
                                                            {{ $cconf[ 'xlator' ][ $row[ $col ] ] }}
                                                        @else
                                                            {{ $row[ $col ] }}
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'YES_NO'] )

                                                        {!! $row[ $col ] ? "<span class='badge text-bg-success'>Yes</span>" : "<span class='badge text-bg-danger'>No</span>" !!}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'INVERSE_YES_NO'] )

                                                        {!! !$row[ $col ] ? "<span class='badge text-bg-success'>Yes</span>" : "<span class='badge text-bg-danger'>No</span>" !!}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'REPLACE'] )

                                                        {!! str_replace( '%%COL%%', e( $row[ $col ] ), $cconf[ 'subject' ] ) !!}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'SPRINTF'] )

                                                        {!! sprintf( $cconf[ 'sprintf' ], e( $row[ $col ] ) ) !!}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'DATETIME'] )

                                                        @if( $row[ $col ] !== null )
                                                            {{ Carbon\Carbon::create( $row[ $col ] )->format( 'Y-m-d H:i:s' ) }}
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'UNIX_TIMESTAMP'] )

                                                        @if( $row[ $col ] )
                                                            {{ Carbon\Carbon::createFromTimestamp( $row[ $col ] )->format( 'Y-m-d H:i:s' ) }}
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'DATE'] )

                                                        @if( $row[ $col ] instanceof \DateTime )
                                                            {{ $row[ $col ]->format( 'Y-m-d' ) }}
                                                        @elseif( $row[ $col ] )
                                                            {{ date('Y-m-d', strtotime( $row[ $col ] ) ) }}
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'TIME'] )

                                                        {{ date('H:M:S', strtotime($row[ $col ] ) ) }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'CONST'] )

                                                        {{ $cconf[ 'const' ][ $row[ $col ] ] }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'SCRIPT'] )

                                                        @php
                                                            $params = [];
                                                        @endphp
                                                        @php
                                                            $error = false;
                                                        @endphp

                                                        @foreach( $cconf[ 'params' ] as $key => $val )
                                                            @if( isset( $row[ $val ] ) )
                                                                @php
                                                                    $params[ $key ] = $row[ $val ];
                                                                @endphp
                                                            @else
                                                                @php
                                                                    $error = true;
                                                                @endphp
                                                                @break
                                                            @endif
                                                        @endforeach

                                                        @if( !$error )
                                                            @include( $cconf['script'], $params )
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'LABEL'] )

                                                        @if( isset( $cconf[ 'explode'] ) )

                                                            @if( strpos( $row[ $col ], $cconf[ 'explode' ][ 'delimiter' ] ) !== false )

                                                                @php
                                                                    $exploded = explode( $cconf[ 'explode' ][ 'delimiter' ] , $row[ $col ] );
                                                                @endphp

                                                                @foreach( $exploded as $explode )

                                                                    <span class="badge text-bg-success">{{ $explode }} </span>{!! $cconf[ 'explode' ][ 'replace' ] !!}

                                                                @endforeach

                                                            @else
                                                                <span class="badge text-bg-success">{{ $row[ $col ] }}</span>

                                                            @endif

                                                        @elseif( isset( $cconf[ 'array'] ) )

                                                            @foreach( $row[ $col ] as $item )
                                                                @if( isset( $cconf[ 'array' ][ 'index' ] ) )
                                                                    <span class="badge text-bg-success">{{ $item[ $cconf[ 'array' ][ 'index' ] ] }} </span>{!! $cconf[ 'array' ][ 'replace' ] !!}
                                                                @else
                                                                    <span class="badge text-bg-success">{{ $item }} </span>{!! $cconf[ 'array' ][ 'replace' ] !!}
                                                                @endif

                                                            @endforeach
                                                        @else
                                                            <span class="badge text-bg-success">{{ $row[ $col ] }}</span>
                                                        @endif
                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'ARRAY'] )

                                                        {{ $cconf[ 'source' ][ $row[ $col ] ] ?? $row[ $col ] }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'INTEGER'] )

                                                        {{ (int)$row[ $col ] }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'LIMIT'] )

                                                        {{ Str::limit( $row[ $col ], $cconf[ 'limitTo'] ) }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'TEXT'] )

                                                        {{ $row[ $col ] }}

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'WHO_IS_PREFIX'] )
                                                        @if( $row[ $col ] !== null )
                                                            {!! ViewHelper::whoisPrefix( $row[ $col ], false ) !!}
                                                        @endif

                                                    @elseif( $cconf[ 'type'] === $data[ 'col_types' ][ 'JSON'] )

                                                        @if( $row[ $col ] !== null )
                                                            <a class="{{ $cconf[ "displayAs"] !== 'btn' ?: 'btn btn-white' }} json-view" href="#" data-type="{{ $cconf[ "valueFrom"] }}" data-value='{!! $cconf[ "valueFrom"] === 'DB' ? $row[ $col ] : str_replace( '%%COL%%', e( $row[ $col ] ), $cconf[ 'value' ] ) !!}'>
                                                                {!! $cconf[ "displayAs"] === 'btn' ? 'View Json' : e( $row[ $col ] ) !!}
                                                            </a>
                                                        @endif

                                                    @else

                                                        Type?

                                                    @endif
                                                @else

                                                    {{ $row[ $col ] }}

                                                @endif
                                            </td>
                                        @endif
                                    @endforeach

                                    @if( !isset( $feParams->hideactioncolumn ) || !$feParams->hideactioncolumn )
                                        <td>
                                            @if( $data[ 'view' ]['listRowMenu'] )

                                                @include( $data[ 'view' ]['listRowMenu'], [ 'row' => $row ] )

                                            @else

                                                <div class="btn-group btn-group-sm">

                                                    <a id="e2f-list-view-{{ $row[ 'id' ] }}" class="btn btn-white" href="{{ route($feParams->route_prefix.'@view' , [ 'id' => $row[ 'id' ] ] ) }}" title="Preview">
                                                        <i class="fa fa-eye"></i>
                                                    </a>

                                                    @if( !isset( $feParams->readonly ) || !$feParams->readonly )
                                                        <a class="btn btn-white" id="e2f-list-edit-{{ $row[ 'id' ] }}" href="{{ route($feParams->route_prefix.'@edit' , [ 'id' => $row[ 'id' ] ] ) }} " title="Edit">
                                                            <i class="fa fa-pencil"></i>
                                                        </a>
                                                        <a class="btn btn-white" id='e2f-list-delete-{{ $row[ 'id' ] }}' data-object-id="{{ $row[ 'id' ] }}" href="{{ route( $feParams->route_prefix.'@delete' , [ 'id' => $row[ 'id' ] ]  ) }}"  title="Delete" data-ixp-confirm="Do you really want to delete this {{ $feParams->nameSingular }}?" data-ixp-title="Delete {{ $feParams->titleSingular }}">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if( $data[ 'view' ]['listPostamble'] )
                @include( $data[ 'view' ]['listPostamble'] )
            @endif
        </div>
    </div>
@endsection

@section( 'scripts' )
    @if( $data[ 'view' ][ 'listScript' ] ?? false )
        @include( $data[ 'view' ][ 'listScript' ] )
    @endif

    @if( isset( $data[ 'view' ][ 'common' ] ) )
        @include( $data[ 'view' ][ 'common' ] )
    @endif

    @if( $data[ 'view' ][ 'listScriptExtra' ] )
        @include( $data[ 'view' ][ 'listScriptExtra' ] )
    @endif
@endsection
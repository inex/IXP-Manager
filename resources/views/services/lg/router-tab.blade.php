<div class="tab-content well">
    @foreach( $tabRouters as $infra => $info )
        @php
            $formatedName = Str::kebab( strtolower( $infra ) );
        @endphp
        <div class="tab-pane {{ !($infra === array_key_first( $tabRouters ) ) ?: 'active show' }}" id="{!! ViewHelper::attr( $formatedName ) !!}">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills card-header-pills">
                        @foreach( $info as $protocol => $routers )
                            <li class="nav-item" >
                                <a class="nav-link {{ !($protocol === array_key_first( $info ) ) ?: 'active' }}" data-toggle="pill" href="#{!! ViewHelper::attr( $formatedName . '-' . $protocol ) !!}">
                                    IPv{{ $protocol }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        @foreach( $info as $protocol => $routers )
                            <div id="{!! ViewHelper::attr( $formatedName . '-' . $protocol ) !!}" class="tab-pane {{ !($protocol === array_key_first( $info ) ) ?: 'active show' }}">
                                <table class="table table-striped hover table-router">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>
                                                Router
                                            </th>
                                            <th>
                                                Config Last Updated
                                            </th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach( $routers as $router )
                                            <tr data-href="{!! route('lg::bgp-sum', [ 'handle' => e( $router[ 'handle' ] ) ] ) !!}">
                                                <td class="align-middle">
                                                    {{ $router[ 'name' ] }}
                                                </td>
                                                <td class="align-middle">
                                                    {{ $router[ 'updated_at' ] ? $router[ 'updated_at' ]->format( "Y-m-d H:i:s" ) : '(unknown)' }}
                                                </td>
                                                <td>
                                                    <a class="btn btn-primary" href="{!! route('lg::bgp-sum', [ 'handle' => e( $router[ 'handle' ] ) ] ) !!}">
                                                        Looking Glass
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
IXP Manager Settings
@endsection

@section( 'page-header-postamble' )
    <div class="btn-group btn-group-sm ms-auto" role="group">
        <a target="_blank" class="btn btn-white" href="{{ documentation_url( 'features/settings/' ) }}">
            Documentation
        </a>
    </div>
@endsection

@section( 'content' )
<div class="row">
    <div class="col-12">

        {!! AlertContainer::html() !!}

        @if( count( $errors ) )
            <div class="alert alert-danger mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="text-center"><i class="fa fa-exclamation-triangle fa-2x "></i></div>
                    <div class="flex-grow-1 ms-3">
                        There were validation errors with your settings. Please correct them and try again.<br><br>

                        <ul>
                        @foreach( $errors->all() as $error )
                            <li> {{ $error }} </li>
                        @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="card col-sm-12">
            <div class="card-body">

                {!! Former::open()->method('POST')
                        ->id('envForm')
                        ->action(route('settings@update'))
                        ->customInputWidthClass( 'col-8' )
                        ->customLabelWidthClass( 'col-4' )
                        ->actionButtonsCustomClass( "grey-box")
                        ->rules($rules) !!}

                <ul class="tabNavMenu" id="envFormTabs">

                    @php
                        $firstTab = array_keys( $settings["panels"] )[0];
                    @endphp
                    @foreach( $settings["panels"] as $panel => $content )

                        <li>
                            <button class="tabButton {{ $panel === ($tab ?: $firstTab) ? 'active' : '' }}"
                                id="{{ $panel }}-tab" data-target="#{{ $panel }}-content" type="button"
                            >{{ $content["title"] }}</button>
                        </li>

                    @endforeach

                </ul>

                <div class="tabContent" id="envFormTabContents">

                    @php
                        $firstTab = array_keys( $settings["panels"] )[0];
                    @endphp
                    @foreach( $settings["panels"] as $panel => $content )

                        <div class="tabPanel {{ $panel === ($tab ?: $firstTab) ? 'active' : '' }}" id="{{ $panel }}-content" role="tabpanel" aria-labelledby="{{ $panel }}-content">

                            @if( isset( $content["description"] ) && $content["description"] !== "" )

                                <div class="alert alert-info" role="alert">
                                    <div class="d-flex align-items-center">
                                        <div class="text-center">
                                            <i class="fa fa-question-circle fa-2x"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">{!! $content["description"] !!}</div>
                                    </div>
                                </div>

                            @endif

                            @foreach( $content["fields"] as $field => $param )
                                @php
                                    $label = $param["name"];

                                    if( isset( $param["docs_url"] ) && $param["docs_url"] ) {
                                        $label .= ' <a href="' . ( str_starts_with( $param["docs_url"], 'https://' ) ? $param["docs_url"] : documentation_url( $param["docs_url"] ) ) . '" target="_blank"><i class="ms-2 fa fa-up-right-from-square"></i></a>';
                                    }

                                    // value comes from config, not .env, as config() includes defaults and anything set in .env
                                    $value = config( $param['config_key'] );
                                @endphp
                            <div class="inputWrapper">
                                @php
                                    switch( $param["type"] ) {

                                        case 'radio':
                                            if( isset( $param["invert"] ) && $param["invert"] ) {
                                                $value = !$value;
                                            }
                                            echo Former::checkbox($field)->label($label)->check( (bool)$value );
                                            break;

                                        case 'select':
                                            if( $param["options"]["type"] === 'array' ) {
                                                $options = $param["options"]["list"];
                                            } else if( $param["options"]["type"] === 'countries' ) {
                                                $options = ViewHelper::getCountriesSelection();
                                            } else {
                                                $options = ViewHelper::getSelectOptions( $param["options"]["list"]['model'], $param["options"]["list"]['key'], $param["options"]["list"]["value"] );
                                            }

                                            echo Former::select($field)->label($label)->options($options,$value)
                                                    ->placeholder('Select an option')
                                                    ->addClass( 'chzn-select' );
                                            break;

                                        case 'textarea':
                                            echo Former::textarea($field)->label($label)->value($value);
                                            break;

                                        default: // text
                                            echo Former::text($field)->label($label)->value($value);

                                    } // switch type
                                @endphp
                                @if( isset( $param["help"] ) && $param["help"] !== '' )
                                        <div class="small"><i class="fa fa-info-circle text-primary"></i> {!! $param["help"] !!}</div>
                                    @endif
                            </div>
                            @endforeach

                        </div>

                        @endforeach

                    </div>

                    {!! Former::actions(
                            Former::primary_submit( 'Save Changes' )->id('updateButton')->class( "mb-2 mb-sm-0" )->disabled( $readOnly )
                        ) !!}

                    <div class="text-muted small mt-2">
                        <code>.env</code> last modified: {{ $lastModified }}
                    </div>

                   {!! Former::close() !!}

            </div>
        </div>

    </div>
</div>
@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [ 'script' => 'settings/index' ] )
    @if( app()->environment( 'testing' ) )
        @include( 'settings/js/tests-delay-redirect' )
    @endif
@endsection

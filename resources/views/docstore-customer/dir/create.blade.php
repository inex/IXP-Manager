@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }} Document Store / {{ $dir ? 'Edit' : 'Create' }} Directory
@endsection

@section( 'page-header-postamble' )

    <div class="btn-group btn-group-sm ml-auto" role="group">
        <a target="_blank" class="btn btn-white" href="https://docs.ixpmanager.org/latest/features/docstore/">
            Documentation
        </a>
    </div>

@endsection

@section( 'content' )
    {!! AlertContainer::html() !!}
    <div class="card-body">

        {!! Former::open()->method( $dir ? 'put' : 'post' )
            ->id( 'form' )
            ->action( $dir ? route ( 'docstore-c-dir@update', [ 'cust' => $cust, 'dir' => $dir->id ] ) : route ( 'docstore-c-dir@store', [ 'cust' => $cust ] ) )
            ->actionButtonsCustomClass( "grey-box")
            ->class('col-8')
            ->rules([
                'name' => 'required|max:100'
            ]) !!}

        {!! Former::text( 'name' )
            ->label( 'Name' )
            ->autofocus()
            ->blockHelp( "The name of the directory (this is as it appears on listings in the web interface rather than on the filesystem)." ) !!}

        {!! Former::select( 'parent_dir_id' )
            ->label( 'Parent Directory' )
            ->fromQuery( $dirs, fn ($dir) => htmlentities( $dir->name, ENT_QUOTES, 'UTF-8', double_encode: false ) )
            ->addClass( 'chzn-select' )
            ->blockHelp( "Where to create the new directory." ) !!}

        <div class="form-group">

            <div class="col-lg-offset-2 col-sm-offset-2">
                <div class="card mt-4">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-body-note nav-link active" href="#body">Description</a>
                            </li>
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-preview-note nav-link" href="#preview">Preview</a>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content card-body">
                        <div role="tabpanel" class="tab-pane show active" id="body">
                            {!! Former::textarea( 'description' )
                                ->id( 'description' )
                                ->label( '' )
                                ->rows( 5 )
                                ->blockHelp( "If you enter content here, it will appear at the top of the "
                                    . "directory listing in a well element (bordered and emphasised). This is useful to explain the content of "
                                    . "a directory.<br><br>This field supports markdown." ) !!}
                        </div>
                        <div role="tabpanel" class="tab-pane" id="preview">
                            <div class="bg-light p-4 well-preview">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {!! Former::hidden( 'cust_id' )
            ->value( $cust->id ) !!}

        {!! Former::actions(
            Former::primary_submit( $dir ? 'Save' : 'Create' )->class( "mb-2 mb-sm-0" ),
            Former::secondary_link( 'Cancel' )->href( redirect()->back()->getTargetUrl() )->class( "mb-2 mb-sm-0" ),
            Former::success_button( 'Help' )->id( 'help-btn' )->class( "mb-2 mb-sm-0" )
        ) !!}

        {!! Former::close() !!}

    </div>

@endsection

@section( 'scripts' )
    <script type="module">

        @if( $dir )
            $( document ).ready(function() {
                $( "#parent_dir_id option[value=" + {!! $dir->id !!} +"]" ).attr( 'disabled','disabled' );
            });
        @endif

    </script>
@endsection
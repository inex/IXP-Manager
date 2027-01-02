{!! Former::open()->method( 'POST' )
    ->action( "#" )
    ->customInputWidthClass( 'col-sm-8' )
    ->id( "form-peering-request" ) !!}

    @if( $form === "email" )
        {!! Former::text( 'to' )
            ->label( 'To' )
            ->required() !!}

        {!! Former::text( 'cc' )
            ->label( 'CC' ) !!}

        {!! Former::text( 'bcc' )
            ->label( 'BCC' ) !!}

        {!! Former::text( 'subject' )
            ->label( 'Subject' )
            ->required() !!}

        <div class="mb-3">
            <div class="card mt-4">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-body-note nav-link active" href="#body">Messages</a>
                        </li>
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-preview-note nav-link" href="#preview">Preview</a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content card-body">
                    <div role="tabpanel" class="tab-pane show active" id="body">
                        <textarea class="form-control" style="font-family:monospace;" rows="30" id="message" name="message">@include( 'peering-manager/peering-message', [ "peer" => $peer, "pp" => $pp, "user" => \IXP\Models\User::find( Auth::id() ) ] )</textarea>
                    </div>
                    <div role="tabpanel" class="tab-pane" id="preview">
                        <div class="bg-light p-4 well-preview">
                            Loading...
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @else

        <div class="mb-3">
            <div class="card mt-4">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-body-note nav-link active" href="#body">Notes</a>
                        </li>
                        <li role="presentation" class="nav-item">
                            <a class="tab-link-preview-note nav-link" href="#preview">Preview</a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content card-body">
                    <div role="tabpanel" class="tab-pane show active" id="body">
                        <textarea class="form-control" style="font-family:monospace;" rows="20" id="peering-manager-notes" name="peering-manager-notes">{{ $peeringManager->notes }}</textarea>
                    </div>
                    <div role="tabpanel" class="tab-pane" id="preview">
                        <div class="bg-light p-4 well-preview">
                            Loading...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {!! Former::hidden( 'peerid' )
        ->id( 'peerid' )
        ->value( $peer->id ) !!}

{!! Former::close() !!}

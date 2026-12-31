@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
    <a href="{{ route( "customer@overview" , [ 'cust' => $c->id ] ) }}" >
        {{ $c->name }}
    </a>
    /
    Welcome Email
@endsection

@section( 'content' )
    <div class="row">
        <div class="col-md-12">
            {!! AlertContainer::html() !!}
            <div class="alert alert-info" role="alert">
                Please see the <a target="_blank" href="https://docs.ixpmanager.org/latest/usage/customers/#welcome-emails">official documentation</a> for information on welcome emails and instructions on how to customise the content.
            </div>
            <legend>
                Send Welcome Email
            </legend>
            {!! Former::open()->method( 'POST' )
                ->action( route( 'customer@send-welcome-email', [ 'cust' => $c->id ] ) )
                ->addClass( 'col-md-12' ) !!}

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

            <div class="col-lg-offset-2 col-sm-offset-2">
                <div class="card mt-4">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-body-note nav-link active" href="#body">Body</a>
                            </li>
                            <li role="presentation" class="nav-item">
                                <a class="tab-link-preview-note nav-link" href="#preview">Preview</a>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content card-body">
                        <div role="tabpanel" class="tab-pane show active" id="body">
                            <textarea class="bootbox-input bootbox-input-textarea form-control" style="font-family:monospace;" rows="30" id="message" name="message">{!! old( 'message' ) === null ? $body : e( old( 'message' ) ) !!}</textarea>
                        </div>
                        <div role="tabpanel" class="tab-pane" id="preview">
                            <div class="bg-light p-4 well-preview">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
            </div>

            <div class="col-sm-12 text-center mt-4 bg-light shadow-sm p-3">
                {!! Former::actions(
                    Former::primary_submit( 'Send Email' ),
                    Former::secondary_link( 'Cancel' )->href( route( "customer@overview" , [ 'cust' => $c->id ] ) )
                ) !!}
            </div>

            {!! Former::close() !!}
        </div>
    </div>
@endsection
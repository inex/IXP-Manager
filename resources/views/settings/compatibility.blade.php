@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
IXP Manager Settings
@endsection

@section( 'content' )
<div class="row">
    <div class="col-12">

        {!! AlertContainer::html() !!}

        <h3>Welcome to IXP Manager's UI frontend for the <code>.env</code> configuration file.</h3>

        <p>
            You are seeing this page because we have found element(s) in your <code>.env</code> file that are not compatible with the IXP Manager UI.
            Please see the above (first) issue and correct it, and then try again.
        </p>

        <p>
            We also have <a href="https://docs.ixpmanager.org/{{ DOCUMENTATION_VERSION }}/features/settings/" target="_blank">documentation on the
            supported dotEnv features here</a>.
        </p>

    </div>
</div>
@endsection

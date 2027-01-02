@extends( 'layouts/ixpv4' )

@section( 'page-header-preamble' )
System Validation

@endsection

@section( 'page-header-postamble' )
<div class="d-flex flex-wrap align-items-center gap-1">
    <span id="loading-spinner" class="loading-results-indicator text-secondary me-2">
        <i class="fa fa-spinner fa-spin"></i>
        Performing system validation checks..
    </span>
    <button type="button" data-severity="error" class="severity-toggle border-0 badge text-bg-danger">Error</button>
    <button type="button" data-severity="warning" class="severity-toggle border-0 badge text-bg-warning">Warning</button>
    <button type="button" data-severity="suggestion" class="severity-toggle border-0 badge bg-warning-subtle text-warning-emphasis">Suggestion</button>
    <button type="button" data-severity="info" class="severity-toggle border-0 badge text-bg-info severity-disabled">Info</button>
    <button type="button" data-severity="debug" class="severity-toggle border-0 badge bg-secondary-subtle text-secondary-emphasis severity-disabled">Debug</button>
    <a class="btn btn-white btn-sm ms-2" href="{{ route('validation@start' ) }}" title="Run again">
        <span class="fa fa-rotate-right"></span>
    </a>
</div>
@endsection

@section( 'content' )

    {!! AlertContainer::html() !!}

    <div id="software-table-list" class="card card-body flex-row flex-wrap row-gap-3 mb-4">
    </div>

    <div id="validation-container">
    </div>

    <template id="software-table-row-template">
        <!-- .software-name -->
        <!-- .software-version -->
        <div class="col-12 col-md-6">
            <b class="software-name"></b>
            <div class="software-version text-break"></div>
        </div>
    </template>

    <template id="validation-template">
        <!-- validation-info-button attr title -->
        <!-- validation-info-button attr data-bs-content -->
        <!-- validation-title -->
        <!-- validation-link -->

        <section class="validation-wrapper result-set">
            <h2>
                <span class="validation-title"></span>
                <button type="button" class="validation-info-button btn btn-white btn-sm py-0" data-bs-toggle="popover" data-bs-trigger="focus" title="" data-bs-content="" tabIndex="0">
                    <i class="fa fa-info" aria-hidden="true"></i>
                </button>
                <button type="button" class="validation-failure-button btn btn-danger d-none btn-sm py-0" data-bs-toggle="popover" data-bs-trigger="focus" title="" data-bs-content="" tabIndex="0">
                    <i class="fa fa-exclamation" aria-hidden="true"></i>
                </button>
                <button type="button" class="validation-timeout-button btn btn-warning d-none btn-sm py-0" data-bs-toggle="popover" data-bs-trigger="focus" title="Validation timed out" data-bs-content="The timeout was reached before results could be reported" tabIndex="0">
                    <i class="fa fa-clock-rotate-left" aria-hidden="true"></i>
                </button>
            </h2>
        </section>
    </template>

    <template id="result-template">
        <!-- validation-result attr data-severity -->
        <!-- severity  -->
        <div class="validation-result result-line" data-severity="">
            <div class="d-flex align-items-start">
                <span class="severity result-type"></span>
                <div class="validation-content-container flex-grow-1">
                    <div class="validation-header">
                        <span class="validation-content"></span>
                        <i class="d-none fa fa-caret-down validation-extra-content-icon"></i>
                    </div>
                    <div class="validation-extra-content result-more d-none"></div>
                </div>
                <div class="d-flex gap-3">
                    <a href="#" target="_blank" class="validation-call-to-action d-none"></a>
                    <a href="#" target="_blank" class="validation-docs-link d-none" title="Documentation"><i class="fa fa-book"></i></a>
                    <a href="#" target="_blank" class="validation-settings-link d-none" title="Settings"><i class="fa fa-gear"></i></a>
                </div>
            </div>
        </div>
    </template>

    <template id="no-output-template">
        <div class="result-line">
            <em>This validator did not produce any output</em>
        </div>
    </template>

@endsection

@section( 'scripts' )
    @include( 'layouts/page-script', [
        'script' => 'validation/view',
        'data'   => [ 'url' => route( 'validation-api@get-results', [ 'id' => $jobId ] ) ],
    ] )
@endsection

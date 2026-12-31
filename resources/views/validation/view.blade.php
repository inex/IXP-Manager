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
                <button type="button" class="validation-info-button btn btn-white btn-sm py-0" data-bs-toggle="popover" title="" data-bs-content="" tabIndex="0">
                    <i class="fa fa-info" aria-hidden="true"></i>
                </button>
                <button type="button" class="validation-failure-button btn btn-danger d-none btn-sm py-0" data-bs-toggle="popover" title="" data-bs-content="" tabIndex="0">
                    <i class="fa fa-exclamation" aria-hidden="true"></i>
                </button>
                <button type="button" class="validation-timeout-button btn btn-warning d-none btn-sm py-0" data-bs-toggle="popover" title="Validation timed out" data-bs-content="The timeout was reached before results could be reported" tabIndex="0">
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
<script type="module">
    const jobId = "{!! ViewHelper::js( $jobId ) !!}";

    // Currently relying on these increasing in severity
    let severityBadgeClass = {
        'debug': 'badge bg-secondary-subtle text-secondary-emphasis',
        'info': 'badge text-bg-info',
        'suggestion': 'badge bg-warning-subtle text-warning-emphasis',
        'warning': 'badge text-bg-warning',
        'error': 'badge text-bg-danger',
    };

    let loadingSpinner = $('.loading-results-indicator');
    let validationContainer = $('#validation-container');
    let validationTemplate = $('#validation-template');
    let softwareTableBody = $('#software-table-list');
    let noOutputTemplate = $('#no-output-template');
    let resultTemplate = $('#result-template');

    let jobPollingTimeout = null;

    $( document ).ready( function() {
        loadingSpinner = $('.loading-results-indicator');
        validationContainer = $('#validation-container');
        validationTemplate = $('#validation-template');
        softwareTableBody = $('#software-table-list');
        noOutputTemplate = $('#no-output-template');
        resultTemplate = $('#result-template');

        // Load validation results on page open
        loadJobs();

        /**
         * Flip dropdown caret icon upside down if clicked
         */
        validationContainer.on('click', ".validation-header", function() {
            if ( $(this).closest('.validation-content-container').find(".validation-extra-content").text() ) {
                $(this).find("i.validation-extra-content-icon").toggleClass("fa-rotate-180");
            }
        });

        /**
         * Show/hide extra content when clicked
         */
        validationContainer.on('click','.validation-header', function() {
            $(this).closest('.validation-content-container').find('.validation-extra-content').toggleClass('d-none');
        });

        /**
         * When a severity badge is clicked, toggle opacity, and call toggleInformation
         * to refresh
         */
        $(document).on('click','.severity-toggle',function() {
            $(this).toggleClass('severity-disabled');
            toggleInformation();
        });
    });

    function loadJobs() {
        $.ajax({
            url: '{!! route("validation-api@get-results", ['id' => $jobId]) !!}',
            method: 'GET',
            dataType: 'json',
            success: function(taskData) {
                validationContainer.find('[data-bs-toggle="popover"]').popover('dispose');

                // Clear container for fresh data
                validationContainer.empty();
                softwareTableBody.empty();

                // Loop through each job
                taskData['validations'].forEach(function(validationData) {
                    if (!(validationData.is_complete || validationData.is_timedout)) {
                        return;
                    }
                    let validationFragment = createValidationFragment(validationData);

                    // 3. Loop through and add the child results
                    validationData.results.forEach(function(resultData) {
                        let resultFragment = createValidationResultFragment(resultData);

                        // Append the result clone into the validation clone's list
                        validationFragment.find('.validation-wrapper').append(resultFragment);
                    });

                    // todo: what about timed out message?
                    if (validationData.results.length === 0) {
                        validationFragment.find('.validation-wrapper').append(createNoOutputFragment());
                    }

                    validationData.software.forEach(function (software) {
                        let rowFragment = createSoftwareTableRow(software);
                        softwareTableBody.append(rowFragment);
                    });

                    validationContainer.append(validationFragment);
                });

                toggleInformation();

                if (taskData.complete) {
                    loadingSpinner.remove();
                } else {
                    // Periodic refresh of validation results
                    jobPollingTimeout = setTimeout(function () {
                        loadJobs();
                    }, 1000);
                }
            },
            error: function(xhr, status, error) {
                console.error("Failed to fetch jobs:", error);
                validationContainer.html('<div class="alert alert-danger col-12">Failed to load jobs. Please try again.</div>');
            },
            complete: function() {
                validationContainer.find('[data-bs-toggle="popover"]').popover({
                    trigger: 'focus'
                });
            }
        });
    }

    function createValidationFragment(validationData) {
        let validationClone = $( validationTemplate.prop('content') ).clone();
        validationClone
            .find('.validation-info-button')
            .attr("title", validationData.name)
            .attr("data-bs-content", validationData.description);

        validationClone.find('.validation-title').text(validationData.name);

        if (validationData.is_failed) {
            validationClone.find(".validation-failure-button")
                .removeClass("d-none")
                .attr("title", "An exception occurred while running the validation")
                .attr("data-bs-content", "Uncaught " + validationData['failure']['exception'] + ' at ' + validationData['failure']['file'] + ':' + validationData['failure']['line'] + ": " + validationData['failure']['message']);
        }
        if (validationData.is_timedout) {
            validationClone.find(".validation-timeout-button").removeClass("d-none");
        }

        return validationClone;
    }

    function createNoOutputFragment() {
        return $( noOutputTemplate.prop('content') ).clone();
    }

    function createValidationResultFragment(resultData) {
        let resultClone = $( resultTemplate.prop('content') ).clone();

        resultClone.find('.validation-result').attr("data-severity", resultData.severity);

        resultClone.find('.severity').addClass( severityBadgeClass[ resultData.severity ] ?? severityBadgeClass[ 'info' ] );
        resultClone.find('.severity').text(resultData.severity);
        resultClone.find('.validation-content').text(resultData.message);

        if (resultData.additional_info.length > 0) {
            let extraContent = resultClone.find('.validation-extra-content');
            resultData.additional_info.forEach(function (item) {
                if (item.type === "text") {
                    extraContent.append($("<span>").text(item.text)).append("<br/>")
                } else if (item.type === "url") {
                    const link = $("<a>")
                        .attr("href", item.url)
                        .text(item.text)
                        .attr("target", "_blank")
                        .attr("rel", "noopener noreferrer");

                    extraContent.append($("<span>").append(link)).append("<br/>");
                } else {
                    console.warn("Unhandled additional info type (" + item.type + ")");
                }
            });

            resultClone.find('i.validation-extra-content-icon')
                .removeClass("d-none");
        }

        if (resultData.docs_url != null) {
            resultClone.find('.validation-docs-link')
                .attr('href', resultData.docs_url)
                .removeClass("d-none");
        }
        if (resultData.call_to_action != null) {
            resultClone.find('.validation-call-to-action')
                .attr('href', resultData.call_to_action.url)
                .text(resultData.call_to_action.text)
                .removeClass("d-none");
        }
        if (resultData.settings_url != null) {
            resultClone.find('.validation-settings-link')
                .attr('href', resultData.settings_url)
                .removeClass("d-none");
        }

        return resultClone;
    }

    function createSoftwareTableRow(software) {
        let rowClone = $(  $('#software-table-row-template').prop('content') ).clone();
        rowClone.find('.software-name').text(software.name);
        rowClone.find('.software-version').text(software.version);
        return rowClone;
    }

    /**
     * Based on the set of active result types, hide validation results of types
     * we aren't interested in, and completely hide validations which have no
     * results we are interested in
     */
    function toggleInformation() {

        // This hides a result (inside a validation-wrapper) if it's result type isn't active:
        const badgeButtons = $('.severity-toggle');
        badgeButtons.each( function() {
            let resultType = $(this).data("severity");
            let isDisabled = $(this).hasClass('severity-disabled');

            // Toggle d-none on validation-results of type resultType based on button state
            $(".validation-result[data-severity='" + resultType + "']").toggleClass('d-none', isDisabled);
        });

        $('.validation-wrapper').each(function() {
            let wrapper = $(this);

            // Check if wrapper has results matching at least one active result type
            const hasDisplayedResults = wrapper.find('.validation-result').toArray().some(function(result) {
                const type = $(result).data('severity');
                return $(`.severity-toggle[data-severity="${type}"]:not(.severity-disabled)`).length > 0;
            });

            // Only toggle d-none on the validation-wrapper if the validation didn't fail or timeout,
            // once there are actual validation-results
            const isFailed = !wrapper.find('.validation-failure-button').hasClass('d-none');
            const isTimedOut = !wrapper.find('.validation-timeout-button').hasClass('d-none');
            const hasAnyResults = wrapper.find('.validation-result').length > 0;

            if (hasAnyResults && !isFailed && !isTimedOut) {
                wrapper.toggleClass('d-none', !hasDisplayedResults);
            }
        });
    }
</script>
@endsection

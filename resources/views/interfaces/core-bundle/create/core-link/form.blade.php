<template id="core-link-template">
    <div class="card mt-4 core-link-form">
        <div class="card-header d-flex">
            <div class="me-auto">
                <h4 class="title-new-cl">
                </h4>
            </div>

            <div class="my-auto">
                <button type="button" title="Remove link" class="btn btn-sm btn-white delete-core-link"><i class="fa fa-trash"></i></button>
            </div>
        </div>

        <div class="card-body row">
            <div class="col-sm-12">
                <div class="message-new-cl message"></div>
                <div class="row mb-3">
                    <label data-for="sp-a" class="col-form-label col-sm-6 col-lg-3">Side A Switch Port</label>
                    <div class="col-lg-4 col-sm-6">
                        <select class="form-select chzn-select sp-dd cl-input sp-a" data-value="sp-a" data-value-side="a">
                        </select>
                        <small class="form-text text-muted former-help-text">The switch port for the 'a side' of the core link.</small>
                    </div>
                </div>

                <input data-value="hidden-sp-a" class="cl-input hidden-sp-a" type="hidden" value="null">

                <div class="row mb-3">
                    <label data-for="sp-b" class="col-form-label col-sm-6 col-lg-3">Side B Switch Port</label>
                    <div class="col-lg-4 col-sm-6">
                        <select class="form-select chzn-select sp-dd cl-input sp-b" data-value="sp-b" data-value-side="b">
                        </select>
                        <small class="form-text text-muted former-help-text">The switch port for the 'b side' of the core link.</small>
                    </div>
                </div>

                <input data-value="hidden-sp-b" class="cl-input hidden-sp-b" type="hidden" value="null">

                <div class="row mb-3">
                    <label data-for="enabled-cl" class="col-form-label col-sm-6 col-lg-3">Enabled</label>
                    <div class="col-lg-4 col-sm-6">
                        <input type="hidden" data-value="enabled-cl" class="cl-input checkbox-cl-hidden" value="0">
                        <input data-value="enabled-cl" class="cl-input enabled-cl" type="checkbox" checked="checked" value="1">
                        <small class="form-text text-muted former-help-text">If the core link is enabled. Affects graphing but otherwise informational unless you are provisioning your switches from IXP Manager.</small>
                    </div>
                </div>

                <div class="type-ecmp-only" >
                    <div class="row mb-3">
                        <label data-for="bfd" class="col-form-label col-sm-6 col-lg-3">BFD</label>
                        <div class="col-lg-4 col-sm-6">
                            <input type="hidden" data-value="bfd" class="cl-input checkbox-cl-hidden" value="0">
                            <input data-value="bfd" type="checkbox" class="cl-input bfd" value="1">

                            <small class="form-text text-muted former-help-text">If the BFD protocol should be configured across the links of this bundle. Informational unless you are provisioning your switches from IXP Manager.</small>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label data-for="subnet" class="col-form-label col-sm-6 col-lg-3">Subnet</label>
                        <div class="col-lg-4 col-sm-6">
                            <input class="form-control cl-input subnet" placeholder="192.0.2.0/31" data-value="subnet" type="text">
                            <small class="form-text text-muted former-help-text">The subnet to use across the core link. Informational unless you are provisioning your switches from IXP Manager.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<!-- Modal dialog for views mac address with different formats -->
<div class="modal fade" id="notes-modal" tabindex="-1" role="dialog" aria-labelledby="notes-modal-label">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="notes-modal-label">MAC Address</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="notes-modal-body">
                <div class="input-group">
                    <input class="form-control mac-input lowerCase" readonly id="mac">
                    <button id="btn-copy-mac" class="btn btn-copy btn-white" data-clipboard-action="copy" data-clipboard-target="#mac">
                        <span class="fa fa-copy"></span>
                    </button>
                </div>
                <br>
                <div class="input-group">
                    <input class="form-control mac-input lowerCase" readonly id="macComma">
                    <button id="btn-copy-mac-comma" class="btn btn-copy btn-white" data-clipboard-action="copy" data-clipboard-target="#macComma">
                        <span class="fa fa-copy"></span>
                    </button>
                </div>
                <br>
                <div class="input-group">
                    <input class="form-control mac-input lowerCase" readonly id="macDot">
                    <button id="btn-copy-mac-dot" class="btn btn-copy btn-white" data-clipboard-action="copy" data-clipboard-target="#macDot">
                        <span class="fa fa-copy"></span>
                    </button>
                </div>
                <br>
                <div class="input-group">
                    <input class="form-control mac-input lowerCase" readonly id="macDash">
                    <button id="btn-copy-mac-dash" class="btn btn-copy btn-white" data-clipboard-action="copy" data-clipboard-target="#macDash">
                        <span class="fa fa-copy"></span>
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button id="notes-modal-btn-case"  type="button" class="btn btn-success">
                    <i class="fa fa-text-height"></i> Uppercase
                </button>
                <button id="notes-modal-btn-cancel"  type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>
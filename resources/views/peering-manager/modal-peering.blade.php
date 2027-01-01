<!-- Modal dialog for peering manager -->
<div class="modal fade" id="modal-peering-request" tabindex="-1" role="dialog" aria-labelledby="notes-modal-label">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="modal-peering-request-content">

            <div class="modal-header">
                <h4 class="modal-title" id="peering-modal-label"></h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body" id="peering-modal-body">
            </div>
            <div class="modal-footer" id="modal-peering-request-footer">
                <button id="modal-peering-request-close"  type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="button" class="btn btn-primary btn-footer-modal btn-footer-modal-email collapse" id="modal-peering-request-marksent" data-how="marksent" data-bs-toggle="tooltip" title="Don't send this email but mark it as sent - useful if you are sending requests manually but want to track them here." >
                    Mark Sent
                </button>
                <button type="button" class="btn btn-primary btn-footer-modal btn-footer-modal-email collapse" id="modal-peering-request-sendtome" data-how="sendtome" data-bs-toggle="tooltip" title="Just send this email to me so I can see how it looks." >
                    Send to Me
                </button>
                <button type="button" class="btn btn-success btn-footer-modal btn-footer-modal-email collapse" id="modal-peering-request-send" data-how="send" >
                    Send
                </button>
                <button type="button" class="btn btn-success btn-footer-modal btn-footer-modal-note collapse" id="modal-peering-notes-save" >
                    Save
                </button>

            </div>
        </div>
    </div>
</div>
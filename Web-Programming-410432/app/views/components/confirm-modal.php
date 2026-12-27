<?php /** components/confirm-modal.php – نافذة تأكيد واحدة تستخدمها كل النماذج التي عليها data-confirm */ ?>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body pb-2">
                <div class="up-confirm-icon"><i class="bi bi-exclamation-triangle"></i></div>
                <h2 class="modal-title mb-2" id="confirmTitle"><?= e(t('confirm.title')) ?></h2>
                <p class="up-muted mb-0" data-confirm-text></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <button type="button" class="btn btn-danger" data-confirm-ok data-default="<?= e(t('confirm.yes')) ?>"><?= e(t('confirm.yes')) ?></button>
            </div>
        </div>
    </div>
</div>

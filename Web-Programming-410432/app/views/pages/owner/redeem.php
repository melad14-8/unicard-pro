<?php
/**
 * pages/owner/redeem.php – تسجيل استخدام عرض
 * الخطوات: 1) التعرف على الطالب (رقم العضوية أو الوجه)  2) اختيار العرض  3) تأكيد
 * $offers (العروض المتاحة اليوم لمتاجر المالك)
 */
$identifyLabels = [
    'intro' => t('redeem.face_intro'), 'start' => t('face.start'), 'again' => t('redeem.scan_again'), 'stop' => t('redeem.stop'),
    'loading' => t('face.loading'), 'cameraError' => t('face.camera_error'), 'hold' => t('redeem.hold'),
    'matching' => t('redeem.matching'), 'matched' => t('redeem.matched'), 'unknown' => t('redeem.unknown'),
    'reasons' => [
        'no_face' => t('face.r_no_face'), 'many_faces' => t('face.r_many_faces'), 'low_confidence' => t('face.r_low_confidence'),
        'too_far' => t('face.r_too_far'), 'not_centered' => t('face.r_not_centered'), 'too_dark' => t('face.r_too_dark'), 'too_bright' => t('face.r_too_bright'),
    ],
];
?>
<?php View::component('page-head', ['title' => t('nav.redeem'), 'subtitle' => t('redeem.subtitle'),
    'crumbs' => [[t('nav.overview'), url('owner/index.php')], [t('nav.redeem'), null]]]) ?>

<?php if (!$offers): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div><?= e(t('redeem.no_offers')) ?> <a href="<?= e(url('owner/offer-form.php')) ?>"><?= e(t('offers_admin.new')) ?></a></div></div>
<?php endif; ?>

<div class="row g-3">
    <!-- الخطوة 1: التعرف على الطالب -->
    <div class="col-xl-7">
        <section class="up-panel h-100">
            <div class="up-panel__head">
                <h2><span class="up-step-no">1</span><?= e(t('redeem.step1')) ?></h2>
                <div class="up-tabs" role="tablist">
                    <button type="button" class="is-active" data-mode="number" role="tab" aria-selected="true"><i class="bi bi-123 me-1"></i><?= e(t('redeem.by_number')) ?></button>
                    <button type="button" data-mode="face" role="tab" aria-selected="false"><i class="bi bi-person-bounding-box me-1"></i><?= e(t('redeem.by_face')) ?></button>
                </div>
            </div>
            <div class="up-panel__body">
                <div data-pane="number">
                    <form id="lookup-form" class="up-lookup" novalidate>
                        <label class="form-label" for="membership_no"><?= e(t('fields.membership_no')) ?></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                            <input class="form-control up-ltr text-uppercase" id="membership_no" name="membership_no" placeholder="UC-<?= date('Y') ?>-0001"
                                   pattern="[Uu][Cc]-[0-9]{4}-[0-9]{4}" maxlength="12" autocomplete="off" dir="ltr" required>
                            <button class="btn btn-primary" type="submit"><?= e(t('redeem.find')) ?></button>
                        </div>
                        <div class="form-text"><?= e(t('redeem.number_hint')) ?></div>
                    </form>
                </div>
                <div data-pane="face" hidden>
                    <!-- التعرف على الوجه: Computer-Graphics-410448/face-recognition/identify.js -->
                    <div id="face-identify"></div>
                </div>
                <div id="student-result" class="mt-4" hidden aria-live="polite"></div>
            </div>
        </section>
    </div>

    <!-- الخطوة 2 + 3: اختيار العرض والتأكيد -->
    <div class="col-xl-5">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><span class="up-step-no">2</span><?= e(t('redeem.step2')) ?></h2></div>
            <div class="up-panel__body">
                <div class="up-offer-pick" role="radiogroup" aria-label="<?= e(t('redeem.step2')) ?>">
                    <?php foreach ($offers as $i => $o): ?>
                        <label class="up-offer-pick__item">
                            <input type="radio" name="offer_id" value="<?= (int) $o['offer_id'] ?>"<?= $i === 0 ? ' checked' : '' ?>>
                            <span class="up-offer-pick__pct"><?= (int) $o['discount_percent'] ?>%</span>
                            <span class="up-offer-pick__text"><strong><?= e(localized($o, 'title')) ?></strong><small><?= e($o['business_name']) ?> · +<?= (int) $o['points'] ?> <?= e(t('card.pts')) ?> · <?= e(t('redeem.max_uses', ['n' => (int) $o['max_uses_per_student']])) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-accent btn-lg w-100 mt-3" type="button" id="redeem-btn" disabled><i class="bi bi-check2-circle"></i><?= e(t('redeem.confirm')) ?></button>
                <p class="up-faint text-center mt-2 mb-0" id="redeem-hint"><?= e(t('redeem.hint')) ?></p>
            </div>
        </section>
    </div>
</div>

<!-- نافذة نجاح العملية -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <div class="up-success-mark"><i class="bi bi-check-lg"></i></div>
                <h2 class="h4 mt-3" id="success-title"></h2>
                <p class="up-muted" id="success-text"></p>
                <div class="d-flex justify-content-center gap-2" id="success-meta"></div>
            </div>
            <div class="modal-footer justify-content-center">
                <button class="btn btn-primary" type="button" data-bs-dismiss="modal" id="next-student"><?= e(t('redeem.next')) ?></button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="redeem-data"><?= json_encode([
    'lookupUrl'   => url('api/student-lookup.php'),
    'identifyUrl' => url('api/face-identify.php'),
    'redeemUrl'   => url('api/redeem.php'),
    'modelsUrl'   => config('app.graphics_url') . 'face-recognition/models',
    'labels'      => $identifyLabels + [
        'inactive' => t('redeem.inactive'), 'verifiedFace' => t('redeem.verified_face'), 'verifiedNumber' => t('redeem.verified_number'),
        'similarity' => t('redeem.similarity'), 'points' => t('card.pts'), 'level' => t('redeem.level'), 'uses' => t('redeem.uses'),
        'noFace' => t('redeem.student_no_face'), 'badNumber' => t('redeem.bad_number'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

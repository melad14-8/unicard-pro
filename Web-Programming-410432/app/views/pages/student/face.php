<?php
/** pages/student/face.php – تسجيل الوجه. $card */
$faceLabels = [
    'stepCamera' => t('face.step_camera'), 'stepCollect' => t('face.step_collect'), 'stepTrain' => t('face.step_train'), 'stepSave' => t('face.step_save'),
    'intro' => t('face.intro'), 'start' => t('face.start'), 'samples' => t('face.samples'), 'auto' => t('face.auto'),
    'capture' => t('face.capture'), 'reset' => t('face.reset'), 'loading' => t('face.loading'), 'cameraError' => t('face.camera_error'),
    'ready' => t('face.ready'), 'training' => t('face.training'), 'trained' => t('face.trained'), 'testTitle' => t('face.test_title'),
    'accuracy' => t('face.accuracy'), 'meanDistance' => t('face.mean_distance'), 'maxDistance' => t('face.max_distance'),
    'threshold' => t('face.threshold'), 'testHint' => t('face.test_hint'), 'save' => t('face.save'), 'saved' => t('face.saved'),
    'lowAccuracy' => t('face.low_accuracy'),
    'reasons' => [
        'no_face' => t('face.r_no_face'), 'many_faces' => t('face.r_many_faces'), 'low_confidence' => t('face.r_low_confidence'),
        'too_far' => t('face.r_too_far'), 'not_centered' => t('face.r_not_centered'), 'too_dark' => t('face.r_too_dark'), 'too_bright' => t('face.r_too_bright'),
    ],
];
?>
<?php View::component('page-head', ['title' => t('nav.face_id'), 'subtitle' => t('face.subtitle'),
    'crumbs' => [[t('nav.overview'), url('student/index.php')], [t('nav.face_id'), null]]]) ?>

<?php if ($card['has_face']): ?>
    <div class="alert alert-success">
        <i class="bi bi-shield-check"></i>
        <div class="flex-grow-1"><strong><?= e(t('face.enrolled_title')) ?></strong><br><?= e(t('face.enrolled_text', ['n' => (int) $card['face_samples']])) ?></div>
        <button class="btn btn-sm btn-light-danger" type="button" id="face-delete" data-confirm-text="<?= e(t('face.delete_confirm')) ?>"><i class="bi bi-trash"></i><?= e(t('face.delete')) ?></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-xxl-9">
        <section class="up-panel">
            <div class="up-panel__body">
                <!-- واجهة التسجيل من مادة الرسم بالحاسوب: face-recognition/enroll.js -->
                <div id="face-enroll"></div>
            </div>
        </section>
    </div>
    <div class="col-xxl-3">
        <section class="up-panel up-panel__body">
            <h3 class="h6"><i class="bi bi-lightbulb me-1 text-warning"></i><?= e(t('face.tips_title')) ?></h3>
            <ul class="up-tips">
                <li><?= e(t('face.tip1')) ?></li><li><?= e(t('face.tip2')) ?></li><li><?= e(t('face.tip3')) ?></li><li><?= e(t('face.tip4')) ?></li>
            </ul>
            <div class="up-help mt-3"><i class="bi bi-lock"></i><div><?= e(t('face.privacy')) ?></div></div>
        </section>
    </div>
</div>

<script type="application/json" id="face-data"><?= json_encode([
    'labels'    => $faceLabels,
    'modelsUrl' => config('app.graphics_url') . 'face-recognition/models',
    'saveUrl'   => url('api/face.php'),
    'samples'   => 5,
    'threshold' => (float) config('face.match_threshold'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

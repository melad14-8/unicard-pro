<?php
/** pages/student/profile.php – الملف الشخصي + محرر الصورة. $card, $errors */
$editorLabels = [
    'preview' => t('photo.preview'), 'choose' => t('photo.choose'), 'chooseHint' => t('photo.choose_hint'), 'change' => t('photo.change'),
    'rotate' => t('photo.rotate'), 'flip' => t('photo.flip'), 'autoCrop' => t('photo.auto_crop'), 'compare' => t('photo.compare'),
    'brightness' => t('photo.brightness'), 'contrast' => t('photo.contrast'), 'filters' => t('photo.filters'),
    'threshold' => t('photo.threshold'), 'strength' => t('photo.strength'), 'histogram' => t('photo.histogram'),
    'save' => t('photo.save'), 'reset' => t('photo.reset'), 'badType' => t('photo.bad_type'),
    'noFace' => t('photo.no_face'), 'faceFound' => t('photo.face_found'), 'noFaceLib' => t('photo.no_face_lib'),
    'f' => [
        'none' => t('photo.f_none'), 'grayscale' => t('photo.f_grayscale'), 'sepia' => t('photo.f_sepia'), 'invert' => t('photo.f_invert'),
        'threshold' => t('photo.f_threshold'), 'posterize' => t('photo.f_posterize'), 'blur' => t('photo.f_blur'), 'sharpen' => t('photo.f_sharpen'),
        'edges' => t('photo.f_edges'), 'emboss' => t('photo.f_emboss'), 'segment' => t('photo.f_segment'),
        'red' => t('photo.f_red'), 'green' => t('photo.f_green'), 'blue' => t('photo.f_blue'),
    ],
];
?>
<?php View::component('page-head', ['title' => t('nav.profile'), 'subtitle' => t('profile.subtitle'),
    'crumbs' => [[t('nav.overview'), url('student/index.php')], [t('nav.profile'), null]]]) ?>

<div class="row g-3">
    <div class="col-xl-4">
        <section class="up-panel">
            <div class="up-panel__body text-center">
                <span class="up-avatar up-avatar--lg mb-3" id="profile-avatar">
                    <?php if ($card['photo_path']): ?><img src="<?= e(photo_url($card['photo_path'])) ?>" alt=""><?php else: ?><?= e(initials($card['full_name'])) ?><?php endif; ?>
                </span>
                <h2 class="h5 mb-1"><?= e($card['full_name']) ?></h2>
                <p class="up-muted mb-2 up-ltr"><?= e($card['membership_no']) ?></p>
                <?php View::component('status', ['status' => $card['student_status']]) ?>
                <?php View::component('level', ['level' => $card['level']]) ?>
            </div>
            <ul class="up-kv">
                <li><span><?= e(t('fields.email')) ?></span><strong><?= e($card['email']) ?></strong></li>
                <li><span><?= e(t('fields.university_id')) ?></span><strong><?= e(localized($card, 'university')) ?></strong></li>
                <li><span><?= e(t('fields.student_number')) ?></span><strong class="up-ltr"><?= e($card['student_number']) ?></strong></li>
            </ul>
        </section>
    </div>
    <div class="col-xl-8">
        <section class="up-panel">
            <div class="up-panel__head"><h2><i class="bi bi-person-gear"></i><?= e(t('profile.edit')) ?></h2></div>
            <form class="up-panel__body needs-validation" method="post" novalidate>
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-md-6"><?php View::component('field', ['name' => 'full_name', 'label' => t('fields.full_name'), 'required' => true, 'value' => old('full_name', $card['full_name']), 'errors' => $errors, 'attrs' => 'minlength="3" maxlength="100"']) ?></div>
                    <div class="col-md-6"><?php View::component('field', ['name' => 'phone', 'label' => t('fields.phone'), 'type' => 'tel', 'value' => old('phone', (string) $card['phone']), 'errors' => $errors, 'attrs' => 'pattern="\+?[0-9]{7,15}"']) ?></div>
                    <div class="col-md-6"><?php View::component('field', ['name' => 'major', 'label' => t('fields.major'), 'required' => true, 'value' => old('major', $card['major']), 'errors' => $errors, 'attrs' => 'maxlength="100"']) ?></div>
                    <div class="col-md-6"><?php View::component('field', ['name' => 'preferred_lang', 'label' => t('fields.preferred_lang'), 'type' => 'select', 'required' => true, 'value' => old('preferred_lang', Lang::current()), 'options' => ['ar' => 'العربية', 'en' => 'English'], 'errors' => $errors]) ?></div>
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i><?= e(t('common.save')) ?></button>
            </form>
        </section>
    </div>
</div>

<section class="up-panel mt-3" id="photo">
    <div class="up-panel__head">
        <h2><i class="bi bi-image"></i><?= e(t('photo.title')) ?></h2>
        <span class="up-faint d-none d-md-inline"><?= e(t('photo.course_note')) ?></span>
    </div>
    <div class="up-panel__body">
        <p class="up-muted"><?= e(t('photo.intro')) ?></p>
        <!-- محرر الصور من مادة الرسم بالحاسوب: image-processing/photo-editor.js -->
        <div id="photo-editor"></div>
    </div>
</section>

<script type="application/json" id="editor-data"><?= json_encode([
    'labels'     => $editorLabels,
    'modelsUrl'  => config('app.graphics_url') . 'face-recognition/models',
    'initialUrl' => photo_url($card['photo_path']),
    'uploadUrl'  => url('api/photo.php'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

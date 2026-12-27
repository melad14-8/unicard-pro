<?php
/**
 * pages/student/card.php – البطاقة الرقمية
 * البيانات تُمرر لـ JavaScript كـ JSON، و membership-card.js يرسمها SVG ويحرّكها بـ Anime.js
 */
$cardData = [
    'name'       => $card['full_name'],
    'membership' => $card['membership_no'],
    'university' => localized($card, 'university'),
    'major'      => $card['major'],
    'level'      => $card['level'],
    'points'     => (int) $card['points'],
    'photo'      => photo_url($card['photo_path']),
    'initials'   => initials($card['full_name']),
    'qr'         => $card['membership_no'],
    'labels'     => [
        'title' => t('card.title'), 'member' => t('card.member_no'), 'scan' => t('card.scan'),
        'scanHint' => t('card.scan_hint'), 'terms' => t('card.terms'), 'pts' => 'pts', 'flip' => t('card.flip'),
    ],
];
?>
<?php View::component('page-head', ['title' => t('nav.my_card'), 'subtitle' => t('card.subtitle'),
    'crumbs' => [[t('nav.overview'), url('student/index.php')], [t('nav.my_card'), null]]]) ?>
<?php View::partial('../pages/student/_pending', ['card' => $card]) ?>

<div class="up-card-stage">
    <div id="member-card"></div>
    <p class="up-faint text-center mt-3"><i class="bi bi-arrow-repeat me-1"></i><?= e(t('card.flip_hint')) ?></p>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
        <button class="btn btn-outline-primary" type="button" id="flip-card"><i class="bi bi-qr-code"></i><?= e(t('card.show_qr')) ?></button>
        <button class="btn btn-outline-primary" type="button" id="copy-no" data-copy="<?= e($card['membership_no']) ?>" data-done="<?= e(t('card.copied')) ?>"><i class="bi bi-clipboard"></i><?= e(t('card.copy')) ?></button>
        <a class="btn btn-outline-primary" href="<?= e(url('student/profile.php')) ?>#photo"><i class="bi bi-image"></i><?= e(t('card.change_photo')) ?></a>
    </div>
</div>

<div class="row g-3 mt-2">
    <div class="col-md-4"><div class="up-panel up-panel__body h-100"><h3 class="h6"><i class="bi bi-shop me-1 text-success"></i><?= e(t('card.tip1_t')) ?></h3><p class="up-muted small mb-0"><?= e(t('card.tip1')) ?></p></div></div>
    <div class="col-md-4"><div class="up-panel up-panel__body h-100"><h3 class="h6"><i class="bi bi-person-bounding-box me-1 text-success"></i><?= e(t('card.tip2_t')) ?></h3><p class="up-muted small mb-0"><?= e(t('card.tip2')) ?></p></div></div>
    <div class="col-md-4"><div class="up-panel up-panel__body h-100"><h3 class="h6"><i class="bi bi-trophy me-1 text-success"></i><?= e(t('card.tip3_t')) ?></h3><p class="up-muted small mb-0"><?= e(t('card.tip3')) ?></p></div></div>
</div>

<script type="application/json" id="card-data"><?= json_encode($cardData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

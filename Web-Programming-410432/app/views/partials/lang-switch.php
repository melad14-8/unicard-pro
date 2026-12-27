<?php /** partials/lang-switch.php – زر تبديل اللغة (يحفظها في Cookie وفي حساب المستخدم) */ ?>
<a class="up-lang" href="<?= e(url('lang.php', ['to' => Lang::other(), 'back' => $_SERVER['REQUEST_URI'] ?? ''])) ?>"
   lang="<?= e(Lang::other()) ?>" title="<?= e(t('nav.switch_lang')) ?>">
    <i class="bi bi-translate"></i><?= Lang::other() === 'ar' ? 'العربية' : 'English' ?>
</a>

<?php
/**
 * components/offer-results.php – شبكة نتائج العروض
 * تُعرض في الصفحة أول مرة، ويعيد api/offers.php رسمها عند البحث بـ AJAX (نفس القالب = تصميم واحد)
 */
?>
<?php if ($offers): ?>
    <div class="row g-3 up-tickets">
        <?php foreach ($offers as $offer): ?>
            <div class="col-md-6 col-xl-4"><?php View::component('offer-ticket', ['offer' => $offer]) ?></div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="up-panel">
        <?php View::component('empty', ['icon' => 'bi-search', 'title' => t('offers.none'), 'text' => t('offers.none_hint')]) ?>
    </div>
<?php endif; ?>

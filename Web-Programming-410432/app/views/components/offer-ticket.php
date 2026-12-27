<?php
/**
 * components/offer-ticket.php – تذكرة عرض (تُستخدم في الرئيسية، صفحة العروض، ونتائج البحث AJAX)
 * $offer: صف من vw_active_offers
 */
$days = (int) ($offer['days_left'] ?? 99);
?>
<a class="up-ticket" href="<?= e(url('offer.php', ['id' => $offer['offer_id']])) ?>">
    <div class="up-ticket__stub">
        <span class="up-ticket__discount"><?= (int) $offer['discount_percent'] ?><small>%</small></span>
        <span class="up-ticket__off"><?= e(t('offers.off')) ?></span>
    </div>
    <div class="up-ticket__body">
        <span class="up-ticket__business"><i class="bi <?= e($offer['category_icon'] ?? 'bi-shop') ?>"></i><?= e($offer['business_name']) ?><?= !empty($offer['city']) ? ' · ' . e($offer['city']) : '' ?></span>
        <h3 class="up-ticket__title"><?= e(localized($offer, 'title')) ?></h3>
        <div class="up-ticket__meta">
            <span><i class="bi bi-stars"></i><?= e(t('offers.points_n', ['n' => (int) $offer['points']])) ?></span>
            <span class="<?= $days <= 7 ? 'is-soon' : '' ?>"><i class="bi bi-hourglass-split"></i><?= e($days === 0 ? t('offers.last_day') : t('offers.days_left', ['n' => $days])) ?></span>
            <?php if (isset($offer['times_used'])): ?><span><i class="bi bi-people"></i><?= (int) $offer['times_used'] ?></span><?php endif; ?>
        </div>
    </div>
</a>

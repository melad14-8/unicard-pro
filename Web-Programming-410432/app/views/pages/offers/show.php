<?php
/**
 * pages/offers/show.php – تفاصيل عرض
 * $offer (من sp_offer_details)، $related
 */
$available = (int) $offer['is_available'] === 1;
?>
<div class="up-container up-offer">
    <nav class="up-breadcrumb mt-4" aria-label="breadcrumb">
        <a href="<?= e(url()) ?>"><?= e(t('nav.home')) ?></a><span>/</span>
        <a href="<?= e(url('offers.php')) ?>"><?= e(t('nav.offers')) ?></a><span>/</span>
        <span aria-current="page"><?= e(localized($offer, 'title')) ?></span>
    </nav>

    <div class="row g-4 mt-1">
        <div class="col-lg-8">
            <article class="up-offer__main">
                <div class="up-offer__badge">
                    <strong><?= (int) $offer['discount_percent'] ?>%</strong>
                    <span><?= e(t('offers.off')) ?></span>
                </div>
                <div class="up-offer__head">
                    <span class="up-ticket__business"><i class="bi <?= e($offer['category_icon']) ?>"></i><?= e(localized($offer, 'category')) ?></span>
                    <h1><?= e(localized($offer, 'title')) ?></h1>
                    <?php if (!$available): ?><span class="up-status up-status--expired"><?= e(t('offers.unavailable')) ?></span><?php endif; ?>
                </div>
                <?php if ($offer['description']): ?><p class="up-offer__desc"><?= e($offer['description']) ?></p><?php endif; ?>
                <dl class="up-offer__facts">
                    <div><dt><i class="bi bi-stars"></i><?= e(t('fields.points')) ?></dt><dd>+<?= (int) $offer['points'] ?></dd></div>
                    <div><dt><i class="bi bi-calendar-check"></i><?= e(t('offers.valid_until')) ?></dt><dd><?= e(format_date($offer['end_date'])) ?></dd></div>
                    <div><dt><i class="bi bi-arrow-repeat"></i><?= e(t('fields.max_uses_per_student')) ?></dt><dd><?= (int) $offer['max_uses_per_student'] ?></dd></div>
                    <div><dt><i class="bi bi-people"></i><?= e(t('offers.used_times')) ?></dt><dd><?= (int) $offer['times_used'] ?></dd></div>
                </dl>
                <div class="up-help mt-4">
                    <i class="bi bi-info-circle"></i>
                    <div><?= e(t('offers.how_to_use')) ?></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <?php if (Auth::is('student')): ?>
                        <a class="btn btn-accent btn-lg" href="<?= e(url('student/card.php')) ?>"><i class="bi bi-person-vcard"></i><?= e(t('nav.show_card')) ?></a>
                    <?php elseif (!Auth::check()): ?>
                        <a class="btn btn-accent btn-lg" href="<?= e(url('register.php')) ?>"><i class="bi bi-person-vcard"></i><?= e(t('nav.get_card')) ?></a>
                    <?php endif; ?>
                    <a class="btn btn-outline-primary btn-lg" href="<?= e(url('offers.php')) ?>"><?= e(t('offers.back')) ?></a>
                </div>
            </article>
        </div>
        <div class="col-lg-4">
            <aside class="up-panel">
                <div class="up-panel__head"><h2><i class="bi bi-shop"></i><?= e($offer['business_name']) ?></h2></div>
                <div class="up-panel__body">
                    <?php if ($offer['business_description']): ?><p class="up-muted"><?= e($offer['business_description']) ?></p><?php endif; ?>
                    <ul class="up-contact">
                        <li><i class="bi bi-geo-alt"></i><?= e($offer['city']) ?><?= $offer['address'] ? ' – ' . e($offer['address']) : '' ?></li>
                        <?php if ($offer['phone']): ?><li><i class="bi bi-telephone"></i><a class="up-ltr" href="tel:<?= e($offer['phone']) ?>"><?= e($offer['phone']) ?></a></li><?php endif; ?>
                    </ul>
                </div>
            </aside>
            <?php if ($related): ?>
                <h3 class="h6 mt-4 mb-3"><?= e(t('offers.more_from')) ?></h3>
                <div class="d-grid gap-2">
                    <?php foreach ($related as $r): ?>
                        <a class="up-mini-offer" href="<?= e(url('offer.php', ['id' => $r['offer_id']])) ?>">
                            <strong><?= (int) $r['discount_percent'] ?>%</strong>
                            <span><?= e(localized($r, 'title')) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

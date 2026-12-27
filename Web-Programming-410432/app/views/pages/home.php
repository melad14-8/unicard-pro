<?php
/**
 * pages/home.php – الصفحة الرئيسية
 * الأقسام: البطل (Hero) + أرقام، التصنيفات، أفضل العروض، كيف تعمل، لأصحاب المتاجر، الأسئلة الشائعة
 * $stats, $featured, $categories
 */
?>
<!-- ================= Hero ================= -->
<section class="up-hero">
    <svg class="up-hero__pattern" id="hero-pattern" aria-hidden="true"></svg>
    <div class="up-container up-hero__inner">
        <div class="up-hero__copy">
            <span class="up-hero__kicker"><i class="bi bi-patch-check-fill"></i><?= e(t('home.kicker')) ?></span>
            <h1><?= e(t('home.title')) ?></h1>
            <p class="up-hero__lead"><?= e(t('home.lead')) ?></p>

            <!-- البحث السريع ينقل لصفحة العروض مع الكلمة -->
            <form class="up-hero__search" action="<?= e(url('offers.php')) ?>" method="get" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label class="up-visually-hidden" for="hero-q"><?= e(t('offers.search')) ?></label>
                <input id="hero-q" type="search" name="q" placeholder="<?= e(t('home.search_ph')) ?>" maxlength="100">
                <button class="btn btn-accent" type="submit"><?= e(t('home.search_btn')) ?></button>
            </form>

            <div class="up-hero__cta">
                <?php if (!Auth::check()): ?>
                    <a class="btn btn-lg btn-primary" href="<?= e(url('register.php')) ?>"><i class="bi bi-person-vcard"></i><?= e(t('home.cta_student')) ?></a>
                    <a class="btn btn-lg btn-outline-primary" href="<?= e(url('register.php', ['type' => 'owner'])) ?>"><i class="bi bi-shop"></i><?= e(t('home.cta_owner')) ?></a>
                <?php else: ?>
                    <a class="btn btn-lg btn-primary" href="<?= e(url(Auth::home())) ?>"><i class="bi bi-grid"></i><?= e(t('nav.dashboard')) ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="up-hero__visual">
            <!-- البطاقة ترسمها مادة الرسم بالحاسوب: animations/membership-card.js -->
            <div class="up-hero__card" id="hero-card"
                 data-name="<?= e(t('home.demo_name')) ?>" data-university="<?= e(t('home.demo_university')) ?>"
                 data-major="<?= e(t('home.demo_major')) ?>"
                 data-title="<?= e(t('card.title')) ?>" data-member="<?= e(t('card.member_no')) ?>"
                 data-scan="<?= e(t('card.scan')) ?>" data-scan-hint="<?= e(t('card.scan_hint')) ?>"
                 data-terms="<?= e(t('card.terms')) ?>" data-pts="pts" data-flip="<?= e(t('card.flip')) ?>"></div>
            <p class="up-hero__hint"><i class="bi bi-hand-index"></i><?= e(t('home.card_hint')) ?></p>
            <div class="up-hero__float up-hero__float--b" aria-hidden="true"><i class="bi bi-stars"></i><span>+25 <?= e(t('card.pts')) ?></span></div>
        </div>
    </div>

    <div class="up-container">
        <dl class="up-hero__stats">
            <div><dt><?= e(t('home.stat_offers')) ?></dt><dd data-count="<?= (int) ($stats['offers'] ?? 0) ?>"><?= (int) ($stats['offers'] ?? 0) ?></dd></div>
            <div><dt><?= e(t('home.stat_businesses')) ?></dt><dd data-count="<?= (int) ($stats['businesses'] ?? 0) ?>"><?= (int) ($stats['businesses'] ?? 0) ?></dd></div>
            <div><dt><?= e(t('home.stat_students')) ?></dt><dd data-count="<?= (int) ($stats['students'] ?? 0) ?>"><?= (int) ($stats['students'] ?? 0) ?></dd></div>
            <div><dt><?= e(t('home.stat_universities')) ?></dt><dd data-count="<?= (int) ($stats['universities'] ?? 0) ?>"><?= (int) ($stats['universities'] ?? 0) ?></dd></div>
        </dl>
    </div>
</section>

<!-- ================= التصنيفات ================= -->
<section class="up-section">
    <div class="up-container">
        <div class="up-section__head">
            <h2><?= e(t('home.categories')) ?></h2>
            <a href="<?= e(url('offers.php')) ?>" class="btn btn-ghost"><?= e(t('home.all_offers')) ?><i class="bi bi-arrow-<?= Lang::dir() === 'rtl' ? 'left' : 'right' ?>"></i></a>
        </div>
        <div class="up-cats">
            <?php foreach ($categories as $c): ?>
                <a class="up-cat" href="<?= e(url('offers.php', ['category' => $c['category_id']])) ?>">
                    <span class="up-cat__icon"><i class="bi <?= e($c['icon']) ?>"></i></span>
                    <span><?= e(localized($c, 'name')) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= أفضل العروض ================= -->
<section class="up-section up-section--tint">
    <div class="up-container">
        <div class="up-section__head">
            <div>
                <h2><?= e(t('home.featured')) ?></h2>
                <p class="up-muted mb-0"><?= e(t('home.featured_sub')) ?></p>
            </div>
            <a href="<?= e(url('offers.php', ['sort' => 'discount'])) ?>" class="btn btn-outline-primary"><?= e(t('home.all_offers')) ?></a>
        </div>
        <?php if ($featured): ?>
            <div class="row g-3 up-tickets">
                <?php foreach ($featured as $offer): ?>
                    <div class="col-md-6 col-lg-4"><?php View::component('offer-ticket', ['offer' => $offer]) ?></div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?php View::component('empty', ['icon' => 'bi-ticket-perforated', 'title' => t('offers.none')]) ?>
        <?php endif; ?>
    </div>
</section>

<!-- ================= كيف تعمل (خطوات متسلسلة فعلاً) ================= -->
<section class="up-section" id="how">
    <div class="up-container">
        <div class="up-section__head up-section__head--center">
            <h2><?= e(t('home.how')) ?></h2>
            <p class="up-muted"><?= e(t('home.how_sub')) ?></p>
        </div>
        <ol class="up-steps">
            <li><span class="up-steps__icon"><i class="bi bi-person-plus"></i></span><h3><?= e(t('home.step1')) ?></h3><p><?= e(t('home.step1_text')) ?></p></li>
            <li><span class="up-steps__icon"><i class="bi bi-person-vcard"></i></span><h3><?= e(t('home.step2')) ?></h3><p><?= e(t('home.step2_text')) ?></p></li>
            <li><span class="up-steps__icon"><i class="bi bi-person-bounding-box"></i></span><h3><?= e(t('home.step3')) ?></h3><p><?= e(t('home.step3_text')) ?></p></li>
            <li><span class="up-steps__icon"><i class="bi bi-trophy"></i></span><h3><?= e(t('home.step4')) ?></h3><p><?= e(t('home.step4_text')) ?></p></li>
        </ol>
    </div>
</section>

<!-- ================= المستويات ================= -->
<section class="up-section up-section--dark">
    <div class="up-container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <h2><?= e(t('home.levels')) ?></h2>
                <p><?= e(t('home.levels_text')) ?></p>
            </div>
            <div class="col-lg-7">
                <div class="up-levels">
                    <div class="up-levels__item"><?php View::component('level', ['level' => 'Bronze']) ?><strong class="up-ltr">0 – 99</strong><span><?= e(t('card.pts')) ?></span></div>
                    <div class="up-levels__item"><?php View::component('level', ['level' => 'Silver']) ?><strong class="up-ltr">100 – 299</strong><span><?= e(t('card.pts')) ?></span></div>
                    <div class="up-levels__item"><?php View::component('level', ['level' => 'Gold']) ?><strong class="up-ltr">300+</strong><span><?= e(t('card.pts')) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= لأصحاب المتاجر ================= -->
<section class="up-section">
    <div class="up-container">
        <div class="up-partner">
            <div>
                <h2><?= e(t('home.partner')) ?></h2>
                <p class="up-muted"><?= e(t('home.partner_text')) ?></p>
                <ul class="up-checks">
                    <li><i class="bi bi-check2-circle"></i><?= e(t('home.partner_1')) ?></li>
                    <li><i class="bi bi-check2-circle"></i><?= e(t('home.partner_2')) ?></li>
                    <li><i class="bi bi-check2-circle"></i><?= e(t('home.partner_3')) ?></li>
                </ul>
                <a class="btn btn-primary btn-lg mt-2" href="<?= e(url('register.php', ['type' => 'owner'])) ?>"><i class="bi bi-shop"></i><?= e(t('home.cta_owner')) ?></a>
            </div>
            <div class="up-partner__visual" aria-hidden="true">
                <div class="up-partner__scan"><i class="bi bi-person-bounding-box"></i><span><?= e(t('home.partner_scan')) ?></span><b>96%</b></div>
                <div class="up-partner__ok"><i class="bi bi-check-circle-fill"></i><?= e(t('home.partner_ok')) ?></div>
            </div>
        </div>
    </div>
</section>

<!-- ================= الأسئلة الشائعة (Help & documentation) ================= -->
<section class="up-section up-section--tint" id="faq">
    <div class="up-container up-faq-wrap">
        <div class="up-section__head up-section__head--center">
            <h2><?= e(t('home.faq')) ?></h2>
        </div>
        <div class="accordion up-faq" id="faqList">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button<?= $i > 1 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>" aria-expanded="<?= $i === 1 ? 'true' : 'false' ?>" aria-controls="faq<?= $i ?>">
                            <?= e(t("home.q$i")) ?>
                        </button>
                    </h3>
                    <div id="faq<?= $i ?>" class="accordion-collapse collapse<?= $i === 1 ? ' show' : '' ?>" data-bs-parent="#faqList">
                        <div class="accordion-body"><?= e(t("home.a$i")) ?></div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

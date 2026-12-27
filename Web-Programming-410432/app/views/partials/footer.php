<?php /** partials/footer.php – التذييل */ ?>
<footer class="up-footer">
    <div class="up-container">
        <div class="row g-4">
            <div class="col-lg-4">
                <?php View::partial('brand', ['light' => true]) ?>
                <p class="mt-3" style="max-width:34ch"><?= e(t('footer.about')) ?></p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-2">
                <h4><?= e(t('footer.explore')) ?></h4>
                <ul>
                    <li><a href="<?= e(url('offers.php')) ?>"><?= e(t('nav.offers')) ?></a></li>
                    <li><a href="<?= e(url('index.php')) ?>#how"><?= e(t('nav.how')) ?></a></li>
                    <li><a href="<?= e(url('index.php')) ?>#faq"><?= e(t('nav.help')) ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h4><?= e(t('footer.account')) ?></h4>
                <ul>
                    <li><a href="<?= e(url('register.php')) ?>"><?= e(t('nav.get_card')) ?></a></li>
                    <li><a href="<?= e(url('register.php', ['type' => 'owner'])) ?>"><?= e(t('footer.partner')) ?></a></li>
                    <li><a href="<?= e(url('login.php')) ?>"><?= e(t('nav.login')) ?></a></li>
                </ul>
            </div>
            <div class="col-lg-2">
                <h4><?= e(t('footer.api')) ?></h4>
                <ul>
                    <li><a href="<?= e(url('api/offers.php')) ?>" target="_blank" rel="noopener">GET /api/offers.php</a></li>
                </ul>
            </div>
        </div>
        <div class="up-footer__bottom">
            <span>© <?= date('Y') ?> UniCard Pro · <?= e(t('footer.university')) ?></span>
            <span><?= e(t('footer.courses')) ?></span>
        </div>
    </div>
</footer>

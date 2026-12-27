<?php
/**
 * components/page-head.php – عنوان الصفحة في لوحة التحكم
 * $title, $subtitle, $crumbs = [['label', 'url'], ...], $actions (HTML)
 * مسار التنقل (Breadcrumb) يساعد المستخدم يعرف أين هو (Recognition rather than recall)
 */
?>
<div class="up-page-head">
    <div>
        <?php if (!empty($crumbs)): ?>
            <nav class="up-breadcrumb" aria-label="breadcrumb">
                <?php foreach ($crumbs as $i => [$label, $href]): ?>
                    <?php if ($i): ?><span aria-hidden="true">/</span><?php endif; ?>
                    <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <h1><?= e($title) ?></h1>
        <?php if (!empty($subtitle)): ?><p><?= e($subtitle) ?></p><?php endif; ?>
    </div>
    <?php if (!empty($actions)): ?><div class="d-flex flex-wrap gap-2"><?= $actions ?></div><?php endif; ?>
</div>

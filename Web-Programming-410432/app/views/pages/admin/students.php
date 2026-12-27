<?php /** pages/admin/students.php – $students, $status, $q */ ?>
<?php View::component('page-head', ['title' => t('nav.students'), 'subtitle' => t('admin.students_sub', ['n' => count($students)]),
    'crumbs' => [[t('nav.overview'), url('admin/index.php')], [t('nav.students'), null]]]) ?>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <div class="up-tabs">
        <?php foreach (['' => t('common.all'), 'pending' => t('status.pending'), 'active' => t('status.active'), 'suspended' => t('status.suspended')] as $k => $label): ?>
            <a class="<?= $status === $k ? 'is-active' : '' ?>" href="<?= e(url('admin/students.php', array_filter(['status' => $k, 'q' => $q]))) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="d-flex gap-2" role="search">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_students')) ?>" aria-label="<?= e(t('admin.search_students')) ?>">
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
    </form>
</div>

<section class="up-panel">
    <?php if ($students): ?>
    <div class="table-responsive">
        <table class="table up-table">
            <thead><tr><th><?= e(t('admin.student')) ?></th><th><?= e(t('fields.membership_no')) ?></th><th><?= e(t('fields.university_id')) ?></th><th><?= e(t('fields.points')) ?></th><th><?= e(t('nav.face_id')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><div class="up-person"><span class="up-avatar"><?php if ($s['photo_path']): ?><img src="<?= e(photo_url($s['photo_path'])) ?>" alt=""><?php else: ?><?= e(initials($s['full_name'])) ?><?php endif; ?></span>
                        <div><strong><?= e($s['full_name']) ?></strong><small><?= e($s['email']) ?></small></div></div></td>
                    <td><code class="up-ltr"><?= e($s['membership_no']) ?></code><br><small class="up-faint"><?= e(t('fields.student_number')) ?>: <?= e($s['student_number']) ?></small></td>
                    <td class="small"><?= e(localized($s, 'university')) ?><br><span class="up-faint"><?= e($s['major']) ?></span></td>
                    <td><?= (int) $s['points'] ?> <?php View::component('level', ['level' => $s['level']]) ?></td>
                    <td><?= $s['has_face'] ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<span class="up-faint">—</span>' ?></td>
                    <td><?php View::component('status', ['status' => $s['student_status']]) ?></td>
                    <td>
                        <form method="post" class="up-table-actions">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="student_id" value="<?= (int) $s['student_id'] ?>">
                            <input type="hidden" name="filter" value="<?= e($status) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
                            <?php if ($s['student_status'] !== 'active'): ?>
                                <button class="btn btn-sm btn-primary" name="status" value="active"><i class="bi bi-check2"></i><?= e(t('admin.activate')) ?></button>
                            <?php endif; ?>
                            <?php if ($s['student_status'] !== 'suspended'): ?>
                                <button class="btn btn-sm btn-light-danger" name="status" value="suspended" data-confirm="<?= e(t('admin.suspend_confirm', ['name' => $s['full_name']])) ?>" data-confirm-ok="<?= e(t('admin.suspend')) ?>"><i class="bi bi-slash-circle"></i><?= e(t('admin.suspend')) ?></button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <?php View::component('empty', ['icon' => 'bi-mortarboard', 'title' => t('admin.no_results')]) ?>
    <?php endif; ?>
</section>

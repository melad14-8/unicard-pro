<?php /** pages/admin/users.php – $users, $role */ ?>
<?php View::component('page-head', ['title' => t('nav.users'), 'subtitle' => t('admin.users_sub', ['n' => count($users)]),
    'crumbs' => [[t('nav.overview'), url('admin/index.php')], [t('nav.users'), null]]]) ?>

<div class="up-tabs mb-3">
    <?php foreach (['' => t('common.all'), 'student' => t('roles.student'), 'owner' => t('roles.owner'), 'admin' => t('roles.admin')] as $k => $label): ?>
        <a class="<?= $role === $k ? 'is-active' : '' ?>" href="<?= e(url('admin/users.php', array_filter(['role' => $k]))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<section class="up-panel">
    <div class="table-responsive">
        <table class="table up-table">
            <thead><tr><th><?= e(t('admin.user')) ?></th><th><?= e(t('admin.role')) ?></th><th><?= e(t('fields.phone')) ?></th><th><?= e(t('admin.last_login')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><div class="up-person"><span class="up-avatar"><?= e(initials($u['full_name'])) ?></span><div><strong><?= e($u['full_name']) ?></strong><small><?= e($u['email']) ?></small></div></div></td>
                    <td><?= e(t('roles.' . $u['role'])) ?></td>
                    <td class="up-ltr"><?= e($u['phone'] ?? '—') ?></td>
                    <td class="small"><?= e($u['last_login_at'] ? time_ago($u['last_login_at']) : '—') ?></td>
                    <td><?php View::component('status', ['status' => $u['status']]) ?><?php if ($u['is_locked']): ?> <span class="up-status up-status--pending"><i class="bi bi-lock"></i><?= e(t('admin.locked')) ?></span><?php endif; ?></td>
                    <td>
                        <?php if ((int) $u['user_id'] !== (int) Auth::id()): ?>
                        <form method="post" class="up-table-actions">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>"><input type="hidden" name="filter" value="<?= e($role) ?>">
                            <?php if ($u['status'] === 'active'): ?>
                                <button class="btn btn-sm btn-light-danger" name="status" value="blocked" data-confirm="<?= e(t('admin.block_confirm', ['name' => $u['full_name']])) ?>" data-confirm-ok="<?= e(t('admin.block')) ?>"><i class="bi bi-person-slash"></i><?= e(t('admin.block')) ?></button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-primary" name="status" value="active"><i class="bi bi-person-check"></i><?= e(t('admin.unblock')) ?></button>
                            <?php endif; ?>
                        </form>
                        <?php else: ?><span class="up-faint small d-block text-end"><?= e(t('admin.you')) ?></span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

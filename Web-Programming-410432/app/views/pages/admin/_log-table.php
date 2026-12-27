<?php /** جدول سجل العمليات (مشترك بين لوحة المدير وصفحة السجل) */
$tones = ['INSERT' => 'active', 'REGISTER' => 'active', 'REDEEM' => 'approved', 'UPDATE' => 'face', 'STATUS' => 'pending', 'DELETE' => 'suspended', 'LOGIN_LOCK' => 'blocked', 'FACE_ENROLL' => 'face', 'FACE_DEL' => 'paused']; ?>
<div class="table-responsive">
    <table class="table up-table">
        <thead><tr><th>#</th><th><?= e(t('audit.when')) ?></th><th><?= e(t('audit.user')) ?></th><th><?= e(t('audit.action')) ?></th><th><?= e(t('audit.table')) ?></th><th><?= e(t('audit.details')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="up-faint"><?= (int) $r['log_id'] ?></td>
                <td class="small text-nowrap"><?= e(time_ago($r['created_at'])) ?></td>
                <td><?= e($r['user_name']) ?><?php if ($r['user_role']): ?><br><small class="up-faint"><?= e(t('roles.' . $r['user_role'])) ?></small><?php endif; ?></td>
                <td><span class="up-status up-status--<?= e($tones[$r['action']] ?? '') ?>"><?= e($r['action']) ?></span></td>
                <td><code><?= e($r['table_name']) ?></code></td>
                <td class="small" dir="ltr" style="text-align:start"><?= e($r['details']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="text-center up-muted py-4"><?= e(t('audit.empty')) ?></td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php /** شريط تنبيه عندما تكون البطاقة بانتظار تفعيل المدير */
if (($card['student_status'] ?? '') === 'pending'): ?>
    <div class="alert alert-warning"><i class="bi bi-hourglass-split"></i><div><strong><?= e(t('student.pending_title')) ?></strong><br><?= e(t('student.pending_text')) ?></div></div>
<?php elseif (($card['student_status'] ?? '') === 'suspended'): ?>
    <div class="alert alert-danger"><i class="bi bi-slash-circle"></i><div><?= e(t('student.suspended_text')) ?></div></div>
<?php endif; ?>

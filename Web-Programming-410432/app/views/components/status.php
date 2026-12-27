<?php /** components/status.php – شارة حالة: $status (active, pending, approved, suspended, blocked, paused ...) */ ?>
<span class="up-status up-status--<?= e($status) ?>"><?= e(t('status.' . $status)) ?></span>

<?php /** components/level.php – شارة المستوى: $level (Bronze/Silver/Gold) */
$icons = ['Bronze' => 'bi-award', 'Silver' => 'bi-award-fill', 'Gold' => 'bi-trophy-fill']; ?>
<span class="up-level <?= e(level_class($level)) ?>"><i class="bi <?= $icons[$level] ?? 'bi-award' ?>"></i><?= e(t('levels.' . $level)) ?></span>

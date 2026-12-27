<?php
/**
 * components/field.php – حقل نموذج موحّد (Label + Input + رسالة الخطأ من السيرفر + تلميح)
 * $name, $label, $type='text', $value, $required, $attrs (نص خصائص إضافية), $hint, $icon, $options (للـ select)
 * $errors: أخطاء التحقق من السيرفر (Session::errors())
 */
$type = $type ?? 'text';
$errors = $errors ?? [];
$error = $errors[$name] ?? null;
$id = 'f-' . $name;
$value = $value ?? old($name);
$cls = ($type === 'select' ? 'form-select' : 'form-control') . ($error ? ' is-invalid' : '');
$req = !empty($required) ? ' required' : '';
?>
<div class="up-field mb-3">
    <label class="form-label<?= $req ? ' up-required' : '' ?>" for="<?= e($id) ?>"><?= e($label) ?></label>
    <?php if (!empty($icon)): ?><div class="input-group has-validation"><span class="input-group-text"><i class="bi <?= e($icon) ?>"></i></span><?php endif; ?>
    <?php if ($type === 'select'): ?>
        <select class="<?= $cls ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $req ?> <?= $attrs ?? '' ?>>
            <option value=""><?= e(t('common.choose')) ?></option>
            <?php foreach ($options ?? [] as $optValue => $optLabel): ?>
                <option value="<?= e($optValue) ?>"<?= (string) $optValue === (string) $value ? ' selected' : '' ?>><?= e($optLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'textarea'): ?>
        <textarea class="<?= $cls ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="3"<?= $req ?> <?= $attrs ?? '' ?>><?= e($value) ?></textarea>
    <?php else: ?>
        <input class="<?= $cls ?>" type="<?= e($type) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= $req ?> <?= $attrs ?? '' ?>>
    <?php endif; ?>
    <?php if ($error): ?><div class="invalid-feedback d-block" data-js="1"><?= e($error) ?></div><?php endif; ?>
    <?php if (!empty($icon)): ?></div><?php endif; ?>
    <?php if (!empty($hint)): ?><div class="form-text"><?= e($hint) ?></div><?php endif; ?>
</div>

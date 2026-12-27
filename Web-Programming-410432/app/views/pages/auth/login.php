<?php
/**
 * pages/auth/login.php – نموذج تسجيل الدخول
 * $errors (أخطاء السيرفر)، $remembered (الإيميل من Cookie)
 */
?>
<h1><?= e(t('auth.login_title')) ?></h1>
<p class="up-muted mb-4"><?= e(t('auth.login_sub')) ?></p>

<form method="post" action="<?= e(url('login.php')) ?>" class="needs-validation" novalidate>
    <?= Csrf::field() ?>
    <?php View::component('field', [
        'name' => 'email', 'label' => t('fields.email'), 'type' => 'email', 'required' => true, 'icon' => 'bi-envelope',
        'value' => old('email', $remembered), 'errors' => $errors,
        'attrs' => 'autocomplete="email" maxlength="150" data-error="' . e(t('validation.email', ['field' => t('fields.email')])) . '"',
    ]) ?>
    <div class="up-field mb-3">
        <div class="d-flex justify-content-between">
            <label class="form-label up-required" for="f-password"><?= e(t('fields.password')) ?></label>
        </div>
        <div class="up-password">
            <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="f-password" name="password" required autocomplete="current-password"
                   data-error="<?= e(t('validation.required', ['field' => t('fields.password')])) ?>">
            <button class="up-password__toggle" type="button" aria-label="<?= e(t('auth.show_password')) ?>"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"<?= $remembered ? ' checked' : '' ?>>
        <label class="form-check-label" for="remember"><?= e(t('auth.remember')) ?></label>
    </div>
    <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i><?= e(t('nav.login')) ?></button>
</form>

<p class="text-center mt-4 up-muted"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('register.php')) ?>"><?= e(t('nav.get_card')) ?></a></p>

<!-- حسابات تجريبية للمناقشة (كلمة المرور Pass@1234) -->
<details class="up-demo">
    <summary><i class="bi bi-key"></i><?= e(t('auth.demo_accounts')) ?></summary>
    <div class="up-demo__list">
        <?php foreach ([['sara@unicard.ps', 'student'], ['khaled@unicard.ps', 'owner'], ['admin@unicard.ps', 'admin']] as [$mail, $role]): ?>
            <button type="button" class="up-demo__item" data-demo="<?= e($mail) ?>">
                <span><?= e(t('roles.' . $role)) ?></span><code><?= e($mail) ?></code>
            </button>
        <?php endforeach; ?>
        <p class="up-faint mb-0"><?= e(t('auth.demo_password')) ?> <code>Pass@1234</code></p>
    </div>
</details>

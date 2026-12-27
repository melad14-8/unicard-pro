<?php
/**
 * pages/auth/register.php – إنشاء حساب: طالب أو صاحب متجر (تبويبان في نموذج واحد)
 * $type, $errors, $universities, $categories
 */
$uniOptions = [];
foreach ($universities as $u) { $uniOptions[$u['university_id']] = localized($u, 'name'); }
$catOptions = [];
foreach ($categories as $c) { $catOptions[$c['category_id']] = localized($c, 'name'); }
$err = fn (string $f) => isset($errors[$f]) ? '<div class="invalid-feedback d-block" data-js="1">' . e($errors[$f]) . '</div>' : '';
?>
<h1><?= e(t('register.title')) ?></h1>
<p class="up-muted mb-4"><?= e(t('register.sub')) ?></p>

<div class="up-tabs mb-4 w-100" role="tablist">
    <a href="<?= e(url('register.php')) ?>" class="flex-fill text-center<?= $type === 'student' ? ' is-active' : '' ?>" data-type="student" role="tab" aria-selected="<?= $type === 'student' ? 'true' : 'false' ?>"><i class="bi bi-mortarboard me-1"></i><?= e(t('register.as_student')) ?></a>
    <a href="<?= e(url('register.php', ['type' => 'owner'])) ?>" class="flex-fill text-center<?= $type === 'owner' ? ' is-active' : '' ?>" data-type="owner" role="tab" aria-selected="<?= $type === 'owner' ? 'true' : 'false' ?>"><i class="bi bi-shop me-1"></i><?= e(t('register.as_owner')) ?></a>
</div>

<form method="post" action="<?= e(url('register.php')) ?>" class="needs-validation" id="register-form" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="type" id="reg-type" value="<?= e($type) ?>">

    <fieldset>
        <legend class="up-legend"><?= e(t('register.account')) ?></legend>
        <?php View::component('field', ['name' => 'full_name', 'label' => t('fields.full_name'), 'required' => true, 'errors' => $errors,
            'attrs' => 'minlength="3" maxlength="100" autocomplete="name" data-error="' . e(t('validation.min', ['field' => t('fields.full_name'), 'min' => 3])) . '"']) ?>
        <div class="row g-3">
            <div class="col-sm-7">
                <div class="up-field mb-3">
                    <label class="form-label up-required" for="f-email"><?= e(t('fields.email')) ?></label>
                    <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="f-email" name="email" value="<?= e(old('email')) ?>" required maxlength="150" autocomplete="email"
                           data-check-url="<?= e(url('api/check-email.php')) ?>" data-error="<?= e(t('validation.email', ['field' => t('fields.email')])) ?>">
                    <?= $err('email') ?>
                    <div class="form-text" id="email-status" aria-live="polite"></div>
                </div>
            </div>
            <div class="col-sm-5">
                <?php View::component('field', ['name' => 'phone', 'label' => t('fields.phone'), 'type' => 'tel', 'errors' => $errors,
                    'attrs' => 'pattern="\+?[0-9]{7,15}" maxlength="16" autocomplete="tel" placeholder="059xxxxxxx" data-error="' . e(t('validation.phone', ['field' => t('fields.phone')])) . '"']) ?>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-sm-6">
                <div class="up-field mb-3">
                    <label class="form-label up-required" for="f-password"><?= e(t('fields.password')) ?></label>
                    <div class="up-password">
                        <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="f-password" name="password" required minlength="8"
                               pattern="(?=.*\d)(?=.*[A-Za-z\u0600-\u06FF]).{8,}" autocomplete="new-password" data-strength="#pw-strength"
                               data-error="<?= e(t('validation.password', ['field' => t('fields.password')])) ?>">
                        <button class="up-password__toggle" type="button" aria-label="<?= e(t('auth.show_password')) ?>"><i class="bi bi-eye"></i></button>
                    </div>
                    <div class="up-strength" id="pw-strength" data-level="0" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <?= $err('password') ?>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="up-field mb-3">
                    <label class="form-label up-required" for="f-password_confirm"><?= e(t('fields.password_confirm')) ?></label>
                    <input class="form-control<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>" type="password" id="f-password_confirm" name="password_confirm" required autocomplete="new-password"
                           data-match="#f-password" data-error="<?= e(t('validation.matches', ['field' => t('fields.password_confirm')])) ?>">
                    <?= $err('password_confirm') ?>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- حقول الطالب -->
    <fieldset class="reg-part" data-part="student"<?= $type === 'student' ? '' : ' hidden disabled' ?>>
        <legend class="up-legend"><?= e(t('register.study')) ?></legend>
        <?php View::component('field', ['name' => 'university_id', 'label' => t('fields.university_id'), 'type' => 'select', 'required' => true, 'options' => $uniOptions, 'errors' => $errors,
            'attrs' => 'data-error="' . e(t('validation.required', ['field' => t('fields.university_id')])) . '"']) ?>
        <div class="row g-3">
            <div class="col-sm-5">
                <?php View::component('field', ['name' => 'student_number', 'label' => t('fields.student_number'), 'required' => true, 'errors' => $errors,
                    'attrs' => 'inputmode="numeric" pattern="[0-9]{5,20}" maxlength="20" data-error="' . e(t('validation.student_number')) . '"']) ?>
            </div>
            <div class="col-sm-7">
                <?php View::component('field', ['name' => 'major', 'label' => t('fields.major'), 'required' => true, 'errors' => $errors, 'attrs' => 'maxlength="100"']) ?>
            </div>
        </div>
    </fieldset>

    <!-- حقول صاحب المتجر -->
    <fieldset class="reg-part" data-part="owner"<?= $type === 'owner' ? '' : ' hidden disabled' ?>>
        <legend class="up-legend"><?= e(t('register.business')) ?></legend>
        <div class="row g-3">
            <div class="col-sm-7"><?php View::component('field', ['name' => 'business_name', 'label' => t('fields.business_name'), 'required' => true, 'errors' => $errors, 'attrs' => 'minlength="2" maxlength="120"']) ?></div>
            <div class="col-sm-5"><?php View::component('field', ['name' => 'category_id', 'label' => t('fields.category_id'), 'type' => 'select', 'required' => true, 'options' => $catOptions, 'errors' => $errors]) ?></div>
        </div>
        <div class="row g-3">
            <div class="col-sm-5"><?php View::component('field', ['name' => 'city', 'label' => t('fields.city'), 'required' => true, 'errors' => $errors, 'attrs' => 'maxlength="60"']) ?></div>
            <div class="col-sm-7"><?php View::component('field', ['name' => 'address', 'label' => t('fields.address'), 'errors' => $errors, 'attrs' => 'maxlength="200"']) ?></div>
        </div>
        <p class="up-faint"><i class="bi bi-info-circle me-1"></i><?= e(t('register.owner_note')) ?></p>
    </fieldset>

    <div class="form-check mb-4">
        <input class="form-check-input<?= isset($errors['terms']) ? ' is-invalid' : '' ?>" type="checkbox" name="terms" id="terms" value="1" required data-error="<?= e(t('validation.terms')) ?>">
        <label class="form-check-label" for="terms"><?= e(t('register.terms')) ?></label>
        <?= $err('terms') ?>
    </div>
    <button class="btn btn-accent btn-lg w-100" type="submit"><i class="bi bi-person-check"></i><?= e(t('register.submit')) ?></button>
</form>
<p class="text-center mt-4 up-muted"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('nav.login')) ?></a></p>

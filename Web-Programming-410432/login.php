<?php
/**
 * UniCard Pro – login.php : تسجيل الدخول
 * الحماية: CSRF، تحقق في السيرفر، password_verify، قفل بعد 5 محاولات (sp_login_failed)،
 * رقم جلسة جديد بعد الدخول (ضد Session fixation)، و Cookie "تذكر بريدي" اختيارية.
 */
require __DIR__ . '/app/init.php';
Auth::requireGuest();

if (is_post()) {
    Csrf::verify();
    $v = new Validator($_POST);
    $v->required('email')->email('email')->required('password');

    if ($v->fails()) {
        Session::keepForm($_POST, $v->errors());
        redirect('login.php');
    }

    $result = Auth::attempt((string) $v->get('email'), (string) $_POST['password']);
    if (!$result['ok']) {
        Session::keepForm($_POST);
        Session::flash('danger', $result['error']);
        redirect('login.php');
    }

    // Cookie: تذكر البريد 30 يوماً (لا نخزن كلمة المرور أبداً)
    if (!empty($_POST['remember'])) {
        setcookie('remember_email', (string) $v->get('email'), [
            'expires' => time() + 30 * 24 * 3600, 'path' => config('app.base_url'), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    } else {
        setcookie('remember_email', '', ['expires' => time() - 3600, 'path' => config('app.base_url')]);
    }

    Session::flash('success', t('auth.welcome', ['name' => Auth::user()['name']]));
    Auth::redirectAfterLogin();
}

View::render('auth/login', [
    'title'      => t('auth.login_title'),
    'errors'     => Session::errors(),
    'remembered' => (string) ($_COOKIE['remember_email'] ?? ''),
], 'auth');

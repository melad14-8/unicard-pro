<?php
/**
 * UniCard Pro – logout.php : تسجيل الخروج (POST فقط + CSRF حتى لا يُستغل رابط خارجي)
 */
require __DIR__ . '/app/init.php';

if (!is_post()) {
    redirect('');
}
Csrf::verify();
Auth::logout();
Session::flash('info', t('auth.logged_out'));
redirect('');

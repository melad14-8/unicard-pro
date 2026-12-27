<?php
/**
 * UniCard Pro – app/core/Csrf.php
 * حماية CSRF (Cross-Site Request Forgery):
 * موقع خبيث قد يجعل متصفح المستخدم يرسل نموذجاً لموقعنا وهو مسجّل دخول.
 * الحل: رمز عشوائي سري في الجلسة يُرسل مع كل POST، والموقع الخبيث لا يعرفه.
 *
 *   في النموذج:  <?= Csrf::field() ?>
 *   في AJAX:     الـ header  X-CSRF-Token  (يقرأه assets/js/core/ajax.js من <meta name="csrf-token">)
 *   في الصفحة:   Csrf::verify();  قبل معالجة أي POST
 */
declare(strict_types=1);

final class Csrf
{
    /** الرمز الحالي (يُنشأ مرة واحدة لكل جلسة) */
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));      // 64 حرف عشوائي آمن
        }
        return $_SESSION['_csrf'];
    }

    /** حقل مخفي جاهز للنموذج */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    /** هل الرمز المرسل صحيح؟ hash_equals تقارن بوقت ثابت (ضد Timing Attack) */
    public static function isValid(): bool
    {
        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return is_string($sent) && $sent !== '' && hash_equals(self::token(), $sent);
    }

    /** التحقق أو إيقاف الطلب (403 لطلبات AJAX، وإلا رجوع للصفحة مع رسالة) */
    public static function verify(): void
    {
        if (self::isValid()) {
            return;
        }
        if (is_ajax()) {
            Json::error(t('errors.csrf'), 403);      // 403 لأن Apache لا يعرف الرمز 419 ويحوّله إلى 500
        }
        Session::flash('danger', t('errors.csrf'));
        header('Location: ' . back_url());
        exit;
    }
}

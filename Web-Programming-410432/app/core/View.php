<?php
/**
 * UniCard Pro – app/core/View.php
 * عرض ملفات HTML من app/views (الجزء V من MVC).
 *
 * في الصفحة (Controller):
 *     View::render('student/card', ['card' => $card], 'dashboard');
 *
 * يحدث الآتي:
 *  1) app/views/pages/student/card.php يُنفَّذ والمتغير $card متاح داخله
 *  2) ناتجه يوضع في $content داخل app/views/layouts/dashboard.php
 *
 * الملفات الصغيرة المتكررة (تذكرة عرض، شارة حالة ...) في app/views/components:
 *     <?php View::component('offer-ticket', ['offer' => $offer]) ?>
 */
declare(strict_types=1);

final class View
{
    /**
     * @param string $page    مسار داخل app/views/pages بدون .php
     * @param array  $data    المتغيرات المتاحة داخل الصفحة
     * @param string $layout  public | dashboard | auth | none
     */
    public static function render(string $page, array $data = [], string $layout = 'public'): void
    {
        $data['title'] ??= t('app.name');
        $content = self::capture(APP_ROOT . "/views/pages/$page.php", $data);

        if ($layout === 'none') {
            echo $content;
            return;
        }
        echo self::capture(APP_ROOT . "/views/layouts/$layout.php", $data + ['content' => $content]);
    }

    /**
     * ناتج صفحة جزئية كنص (بدون layout). تستخدمه ملفات api/ لترجع HTML جاهزاً لـ AJAX،
     * فيُرسم نفس القالب في الصفحة العادية وفي البحث المباشر (مصدر واحد للتصميم).
     */
    public static function fetch(string $page, array $data = []): string
    {
        return self::capture(APP_ROOT . "/views/pages/$page.php", $data);
    }

    /** ناتج مكوّن كنص (لملفات api/ التي ترجع HTML جاهزاً داخل JSON) */
    public static function fetchComponent(string $name, array $data = []): string
    {
        return self::capture(APP_ROOT . "/views/components/$name.php", $data);
    }

    /** إدراج مكوّن صغير */
    public static function component(string $name, array $data = []): void
    {
        echo self::capture(APP_ROOT . "/views/components/$name.php", $data);
    }

    /** إدراج جزء من الهيكل (navbar, footer, sidebar ...) من app/views/partials */
    public static function partial(string $name, array $data = []): void
    {
        echo self::capture(APP_ROOT . "/views/partials/$name.php", $data);
    }

    /** صفحة خطأ (403 / 404 / 500) */
    public static function error(int $code, ?string $details = null): void
    {
        if (!headers_sent()) {
            http_response_code($code);
        }
        $data = ['code' => $code, 'details' => $details, 'title' => t("errors.$code.title")];
        $page = APP_ROOT . '/views/pages/error.php';
        $layout = APP_ROOT . '/views/layouts/public.php';

        // إذا لم تُبنَ ملفات الواجهة بعد، أو فشل الـ layout نفسه، نعرض صفحة بسيطة جداً
        try {
            if (!is_file($page) || !is_file($layout)) {
                throw new RuntimeException('views not ready');
            }
            $content = self::capture($page, $data);
            echo self::capture($layout, $data + ['content' => $content]);
        } catch (Throwable) {
            echo '<!doctype html><html lang="' . e(Lang::current()) . '" dir="' . e(Lang::dir()) . '"><meta charset="utf-8">'
               . '<title>' . e($data['title']) . '</title><body style="font-family:system-ui;padding:3rem">'
               . '<h1>' . $code . '</h1><p>' . e(t("errors.$code.text")) . '</p>'
               . ($details ? '<pre style="white-space:pre-wrap;background:#f1f5f9;padding:1rem">' . e($details) . '</pre>' : '')
               . '<p><a href="' . e(url()) . '">' . e(t('nav.home')) . '</a></p></body></html>';
        }
    }

    /**
     * تنفيذ ملف PHP وإرجاع ناتجه كنص (Output Buffering).
     * extract() يحوّل ['card' => ...] إلى متغير $card داخل الملف.
     */
    private static function capture(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new RuntimeException("View not found: $file");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}

<?php
/**
 * UniCard Pro – app/core/helpers.php
 * دوال قصيرة تُستخدم في كل مكان (خصوصاً داخل ملفات الـ View).
 */
declare(strict_types=1);

/** قراءة إعداد بالنقاط: config('db.server') */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/**
 * e() = Escape: يحوّل < > " ' & إلى رموز HTML آمنة.
 * كل قيمة تُطبع داخل HTML تمر من هنا → حماية من XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** t() = Translate: نص الواجهة باللغة الحالية: t('nav.offers') أو t('auth.locked', ['minutes' => 5]) */
function t(string $key, array $replace = []): string
{
    return Lang::get($key, $replace);
}

/**
 * localized(): يختار عمود اللغة المناسب من صف قاعدة البيانات.
 * مثال: localized($category, 'name') → name_ar أو name_en حسب اللغة الحالية.
 */
function localized(array $row, string $field): string
{
    $lang = Lang::current();
    return (string) ($row[$field . '_' . $lang] ?? $row[$field . '_en'] ?? $row[$field . '_ar'] ?? '');
}

/** رابط داخل المشروع: url('student/card.php') → /UniCardPro/Web-Programming-410432/student/card.php */
function url(string $path = '', array $query = []): string
{
    $link = config('app.base_url') . ltrim($path, '/');
    return $query ? $link . '?' . http_build_query($query) : $link;
}

/** رابط ملف ثابت مع رقم نسخة (تاريخ التعديل) حتى لا يعرض المتصفح نسخة قديمة من الكاش */
function asset(string $path): string
{
    $file = PROJECT_ROOT . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

/** تحويل لصفحة أخرى وإنهاء التنفيذ (نمط PRG: Post → Redirect → Get) */
function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query));
    exit;
}

/**
 * الرجوع للصفحة السابقة بأمان: نقبل الرابط فقط إذا كان داخل موقعنا
 * (حتى لا يُستغل للتحويل لموقع خارجي: Open Redirect).
 */
function back_url(string $fallback = ''): string
{
    $link = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($link, PHP_URL_HOST);
    $path = (string) parse_url($link, PHP_URL_PATH);
    $ours = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST);

    if ($link !== '' && $host === $ours && str_starts_with($path, (string) config('app.base_url'))) {
        return $link;
    }
    return url($fallback);
}

/** هل الطلب الحالي AJAX؟ (fetch في ملفاتنا يرسل هذا الـ header) */
function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/** هل الطلب POST؟ */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** قيمة نصية من $_GET أو $_POST بعد trim */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** رقم صحيح من الطلب، أو null إذا لم يكن رقماً صحيحاً */
function input_int(string $key): ?int
{
    $value = filter_var($_POST[$key] ?? $_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false ? null : $value;
}

/** القيمة القديمة للحقل بعد فشل التحقق (حتى لا يعيد المستخدم كتابة النموذج) */
function old(string $key, string $default = ''): string
{
    return (string) (Session::oldInput()[$key] ?? $default);
}

/** تاريخ مختصر بلغة الواجهة: 18 ديسمبر 2026 / 18 Dec 2026 */
function format_date(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $time = strtotime($value);
    $month = t('months.' . date('n', $time));
    return date('j', $time) . ' ' . $month . ' ' . date('Y', $time);
}

/** كتابة سطر في ملف السجل: storage/logs/app.log (المجلد محمي من المتصفح بـ .htaccess) */
function app_log(string $level, string $message): void
{
    $dir = PROJECT_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), $level, $message);
    @file_put_contents($dir . DIRECTORY_SEPARATOR . 'app.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * رابط ملف من مجلد مادة الرسم بالحاسوب (Computer-Graphics-410448)
 * مثال: graphics('image-processing/filters.js')
 * ملفات الرسم موجودة في مجلد المادة نفسها، والموقع يستخدمها من هناك (مصدر واحد للكود).
 */
function graphics(string $path): string
{
    $file = dirname(PROJECT_ROOT) . '/Computer-Graphics-410448/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return config('app.graphics_url') . ltrim($path, '/') . '?v=' . $version;
}

/** رابط صورة طالب (أو null إذا لم يرفع صورة) */
function photo_url(?string $path): ?string
{
    return $path ? url($path) : null;
}

/** الحرفان الأولان من الاسم (للصورة الرمزية عند عدم وجود صورة) */
function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [''];
    $first = mb_substr($parts[0], 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/** وقت نسبي مختصر: "منذ 3 أيام" */
function time_ago(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $diff = time() - strtotime($value);
    return match (true) {
        $diff < 60     => t('time.now'),
        $diff < 3600   => t('time.minutes', ['n' => intdiv($diff, 60)]),
        $diff < 86400  => t('time.hours', ['n' => intdiv($diff, 3600)]),
        $diff < 604800 => t('time.days', ['n' => intdiv($diff, 86400)]),
        default        => format_date($value),
    };
}

/** صنف لون شارة المستوى */
function level_class(string $level): string
{
    return 'level-' . strtolower($level);
}

<?php
/**
 * UniCard Pro – app/core/Validator.php
 * التحقق من مدخلات النماذج في السيرفر (Server-side validation).
 * التحقق في المتصفح (HTML5 / JavaScript) للراحة فقط، أما هذا فهو الحماية الحقيقية.
 *
 * مثال:
 *     $v = new Validator($_POST);
 *     $v->required('email')->email('email')->max('email', 150)
 *       ->required('password')->min('password', 8);
 *     if ($v->fails()) {
 *         Session::keepForm($_POST, $v->errors());
 *         redirect('auth/register.php');
 *     }
 *     $email = $v->get('email');
 *
 * لكل حقل يُحفظ أول خطأ فقط، والرسائل من app/lang (validation.*) باسم الحقل من (fields.*).
 */
declare(strict_types=1);

final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $input)
    {
        // trim لكل النصوص مرة واحدة
        $this->data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $input);
    }

    /* ---------- القواعد (كل قاعدة ترجع $this لكتابتها متتالية) ---------- */

    public function required(string $field): self
    {
        $value = $this->data[$field] ?? '';
        if ($value === '' || $value === null || $value === []) {
            $this->fail($field, 'required');
        }
        return $this;
    }

    public function email(string $field): self
    {
        return $this->check($field, fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) !== false, 'email');
    }

    public function min(string $field, int $length): self
    {
        return $this->check($field, fn ($v) => mb_strlen((string) $v) >= $length, 'min', ['min' => $length]);
    }

    public function max(string $field, int $length): self
    {
        return $this->check($field, fn ($v) => mb_strlen((string) $v) <= $length, 'max', ['max' => $length]);
    }

    /** عدد صحيح، مع حد أدنى وأعلى اختياريين */
    public function integer(string $field, ?int $min = null, ?int $max = null): self
    {
        return $this->check($field, function ($v) use ($min, $max) {
            $n = filter_var($v, FILTER_VALIDATE_INT);
            return $n !== false && ($min === null || $n >= $min) && ($max === null || $n <= $max);
        }, 'integer', ['min' => $min ?? '', 'max' => $max ?? '']);
    }

    /** رقم (يقبل الكسور) ضمن مدى */
    public function number(string $field, float $min, float $max): self
    {
        return $this->check($field, function ($v) use ($min, $max) {
            return is_numeric($v) && (float) $v >= $min && (float) $v <= $max;
        }, 'number', ['min' => $min, 'max' => $max]);
    }

    /** القيمة من قائمة مسموحة (مثل الأدوار أو أنواع الخصم) */
    public function in(string $field, array $allowed): self
    {
        return $this->check($field, fn ($v) => in_array((string) $v, array_map('strval', $allowed), true), 'in');
    }

    /** تاريخ بصيغة YYYY-MM-DD (ما يرسله <input type="date">) */
    public function date(string $field): self
    {
        return $this->check($field, function ($v) {
            $d = DateTime::createFromFormat('!Y-m-d', (string) $v);
            return $d !== false && $d->format('Y-m-d') === $v;
        }, 'date');
    }

    /** التاريخ في هذا الحقل لا يسبق الحقل الآخر (مثل end_date بعد start_date) */
    public function dateNotBefore(string $field, string $otherField): self
    {
        $other = (string) ($this->data[$otherField] ?? '');
        return $this->check($field, fn ($v) => $other === '' || $v >= $other, 'date_after',
            ['other' => t('fields.' . $otherField)]);
    }

    /** رقم هاتف: أرقام فقط مع + في البداية اختيارياً، 7 إلى 15 رقماً */
    public function phone(string $field): self
    {
        return $this->check($field, fn ($v) => (bool) preg_match('/^\+?[0-9]{7,15}$/', (string) $v), 'phone');
    }

    /** كلمة مرور قوية: 8 أحرف على الأقل وفيها حرف ورقم */
    public function password(string $field): self
    {
        return $this->check($field, function ($v) {
            return mb_strlen((string) $v) >= 8 && preg_match('/\pL/u', (string) $v) && preg_match('/\d/', (string) $v);
        }, 'password');
    }

    /** تطابق حقلين (تأكيد كلمة المرور) */
    public function matches(string $field, string $otherField): self
    {
        return $this->check($field, fn ($v) => $v === ($this->data[$otherField] ?? null), 'matches');
    }

    /* ---------- النتيجة ---------- */

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** ['email' => 'رسالة', ...] */
    public function errors(): array
    {
        return $this->errors;
    }

    /** إضافة خطأ يدوياً (مثل: البريد مستخدم مسبقاً بعد فحص قاعدة البيانات) */
    public function addError(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    /** القيمة بعد trim (نص فارغ → null، مناسب لأعمدة NULL في قاعدة البيانات) */
    public function get(string $field): mixed
    {
        $value = $this->data[$field] ?? null;
        return $value === '' ? null : $value;
    }

    /* ---------- داخلي ---------- */

    /** تطبيق قاعدة على حقل غير فارغ (الحقل الفارغ تتعامل معه required فقط) */
    private function check(string $field, callable $rule, string $key, array $params = []): self
    {
        if (isset($this->errors[$field])) {
            return $this;                         // يكفي خطأ واحد لكل حقل
        }
        $value = $this->data[$field] ?? '';
        if ($value === '' || $value === null) {
            return $this;                         // حقل اختياري فارغ: لا نتحقق منه
        }
        if (!$rule($value)) {
            $this->fail($field, $key, $params);
        }
        return $this;
    }

    private function fail(string $field, string $key, array $params = []): void
    {
        $this->errors[$field] ??= t('validation.' . $key, ['field' => t('fields.' . $field)] + $params);
    }
}

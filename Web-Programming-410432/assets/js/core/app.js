/* =====================================================================
   UniCard Pro – assets/js/core/app.js
   أدوات JavaScript مشتركة لكل الصفحات:
     1) UC.ajax()      طلبات AJAX (fetch) ترسل وتستقبل JSON + رمز CSRF تلقائياً
     2) UC.toast()     إشعار عائم صغير (حالة النظام: Visibility of system status)
     3) نافذة التأكيد  قبل الحذف أو أي عملية مهمة (Error prevention)
     4) التحقق في المتصفح (Client-side validation) قبل الإرسال
     5) إظهار كلمة المرور + مؤشر قوتها
     6) فتح/إغلاق القوائم في الشاشات الصغيرة
   ===================================================================== */

(function (global) {
    'use strict';

    const doc = document;
    const isAr = doc.documentElement.lang === 'ar';
    const csrf = () => doc.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ---------------- 1) AJAX ----------------
       UC.ajax('api/redeem.php', { method: 'POST', data: { offer_id: 3 } })
       - data كائن عادي → يُرسل JSON
       - data من نوع FormData → يُرسل كما هو (رفع ملفات)
       الرد من السيرفر دائماً: { ok: true, data } أو { ok: false, message }  */
    async function ajax(url, { method = 'GET', data = null } = {}) {
        const headers = { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf(), Accept: 'application/json' };
        let body = null;
        if (data instanceof FormData) {
            body = data;
        } else if (data) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(data);
        }
        loading(true);
        try {
            const res = await fetch(url, { method, headers, body, credentials: 'same-origin' });
            let json;
            try { json = await res.json(); } catch { json = { ok: false, message: isAr ? 'رد غير متوقع من السيرفر' : 'Unexpected server response' }; }
            if (!res.ok || !json.ok) {
                const err = new Error(json.message || (isAr ? 'حدث خطأ' : 'Something went wrong'));
                err.status = res.status;
                err.payload = json;
                throw err;
            }
            return json.data;
        } catch (e) {
            if (e instanceof TypeError) e.message = isAr ? 'تعذّر الاتصال بالسيرفر' : 'Could not reach the server';
            throw e;
        } finally {
            loading(false);
        }
    }

    /** شريط التحميل العلوي أثناء أي طلب */
    let pending = 0;
    function loading(on) {
        let bar = doc.querySelector('.up-loading-bar');
        if (!bar) { bar = doc.createElement('div'); bar.className = 'up-loading-bar'; doc.body.appendChild(bar); }
        pending += on ? 1 : -1;
        bar.classList.toggle('is-active', pending > 0);
    }

    /* ---------------- 2) Toast ---------------- */
    const ICONS = { success: 'bi-check-circle-fill', danger: 'bi-x-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    function toast(type, message, timeout = 4500) {
        let box = doc.querySelector('.up-toasts');
        if (!box) { box = doc.createElement('div'); box.className = 'up-toasts'; box.setAttribute('aria-live', 'polite'); doc.body.appendChild(box); }
        const el = doc.createElement('div');
        el.className = `up-toast up-toast--${type}`;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.innerHTML = `<i class="bi ${ICONS[type] || ICONS.info}"></i><span></span><button type="button" aria-label="close"><i class="bi bi-x-lg"></i></button>`;
        el.querySelector('span').textContent = message;           // textContent = آمن من XSS
        el.querySelector('button').onclick = () => el.remove();
        box.appendChild(el);
        setTimeout(() => el.remove(), timeout);
    }

    /* ---------------- 3) نافذة التأكيد ----------------
       <form data-confirm="هل تريد حذف العرض؟"> ... أو <button data-confirm="..."> داخل نموذج */
    function setupConfirm() {
        const modalEl = doc.getElementById('confirmModal');
        if (!modalEl || !global.bootstrap) return;
        const modal = new global.bootstrap.Modal(modalEl);
        let pendingForm = null, pendingSubmitter = null;
        doc.addEventListener('submit', (e) => {
            const form = e.target;
            const submitter = e.submitter;
            const msg = submitter?.dataset.confirm || form.dataset.confirm;
            if (!msg || form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = form; pendingSubmitter = submitter;
            modalEl.querySelector('[data-confirm-text]').textContent = msg;
            const okBtn = modalEl.querySelector('[data-confirm-ok]');
            okBtn.textContent = submitter?.dataset.confirmOk || form.dataset.confirmOk || okBtn.dataset.default;
            modal.show();
        }, true);
        modalEl.querySelector('[data-confirm-ok]').addEventListener('click', () => {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            modal.hide();
            // نحافظ على اسم/قيمة الزر الذي ضُغط (مثل action=delete)
            if (pendingSubmitter && pendingSubmitter.name) {
                const h = doc.createElement('input');
                h.type = 'hidden'; h.name = pendingSubmitter.name; h.value = pendingSubmitter.value;
                pendingForm.appendChild(h);
            }
            pendingForm.submit();
        });
    }

    /* ---------------- 4) التحقق في المتصفح ----------------
       النماذج التي عليها class="needs-validation": نستخدم HTML5 (required, type=email, min, pattern)
       ونعرض رسالة الحقل من data-error أو رسالة المتصفح.
       ملاحظة: التحقق الحقيقي في السيرفر (Validator.php)، وهذا للراحة وسرعة الاستجابة. */
    function setupValidation() {
        doc.querySelectorAll('form.needs-validation').forEach((form) => {
            form.setAttribute('novalidate', '');
            form.addEventListener('submit', (e) => {
                // تحقق إضافي: تطابق كلمتي المرور
                form.querySelectorAll('[data-match]').forEach((input) => {
                    const other = form.querySelector(input.dataset.match);
                    input.setCustomValidity(other && input.value !== other.value ? (input.dataset.error || 'mismatch') : '');
                });
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    form.querySelectorAll(':invalid').forEach(showError);
                    form.querySelector(':invalid')?.focus();
                    return;
                }
                const btn = e.submitter || form.querySelector('[type=submit]');
                if (btn && !form.dataset.confirm && !btn.dataset.confirm) btn.classList.add('is-loading');
            });
            form.querySelectorAll('input, select, textarea').forEach((input) => {
                input.addEventListener('input', () => { if (input.classList.contains('is-invalid')) showError(input); });
                input.addEventListener('blur', () => { if (input.value !== '') showError(input); });
            });
        });
    }
    function showError(input) {
        const valid = input.checkValidity();
        input.classList.toggle('is-invalid', !valid);
        let fb = input.parentElement.querySelector('.invalid-feedback[data-js]') ||
                 input.closest('.up-field')?.querySelector('.invalid-feedback[data-js]');
        if (!fb) {
            fb = doc.createElement('div');
            fb.className = 'invalid-feedback';
            fb.dataset.js = '1';
            (input.closest('.up-field') || input.parentElement).appendChild(fb);
        }
        fb.textContent = valid ? '' : (input.dataset.error || input.validationMessage);
        fb.style.display = valid ? 'none' : 'block';
    }

    /* ---------------- 5) كلمة المرور ---------------- */
    function setupPasswords() {
        doc.querySelectorAll('.up-password__toggle').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.innerHTML = `<i class="bi ${show ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
                btn.setAttribute('aria-pressed', String(show));
            });
        });
        // القوة: طول ≥ 8، حروف كبيرة وصغيرة، أرقام، رموز
        doc.querySelectorAll('[data-strength]').forEach((input) => {
            const meter = doc.querySelector(input.dataset.strength);
            if (!meter) return;
            input.addEventListener('input', () => {
                const v = input.value;
                let score = 0;
                if (v.length >= 8) score++;
                if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
                if (/\d/.test(v)) score++;
                if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
                meter.dataset.level = v ? Math.max(1, score) : 0;
            });
        });
    }

    /* ---------------- 6) القوائم ---------------- */
    function setupMenus() {
        doc.querySelectorAll('[data-toggle-nav]').forEach((b) => b.addEventListener('click', () => {
            const nav = b.closest('.up-nav');
            const open = nav.classList.toggle('is-open');
            b.setAttribute('aria-expanded', String(open));
        }));
        doc.querySelectorAll('[data-toggle-side]').forEach((b) => b.addEventListener('click', () => {
            doc.querySelector('.up-shell')?.classList.toggle('is-open');
        }));
        doc.querySelector('.up-backdrop')?.addEventListener('click', () => doc.querySelector('.up-shell')?.classList.remove('is-open'));
        doc.addEventListener('keydown', (e) => { if (e.key === 'Escape') doc.querySelector('.up-shell')?.classList.remove('is-open'); });
    }

    /** رسائل التنبيه تختفي بعد فترة (عدا الأخطاء) */
    function autoDismiss() {
        doc.querySelectorAll('.alert[data-autodismiss]').forEach((a) => setTimeout(() => {
            a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(() => a.remove(), 400);
        }, 6000));
    }

    /** تأخير التنفيذ حتى يتوقف المستخدم عن الكتابة (للبحث المباشر) */
    function debounce(fn, ms = 300) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    }

    /** تهريب النص قبل وضعه في HTML (حماية XSS في JavaScript) */
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /** قراءة بيانات JSON مضمنة في الصفحة: <script type="application/json" id="x"> */
    function pageData(id) {
        const el = doc.getElementById(id);
        return el ? JSON.parse(el.textContent) : null;
    }

    doc.addEventListener('DOMContentLoaded', () => {
        setupConfirm();
        setupValidation();
        setupPasswords();
        setupMenus();
        autoDismiss();
    });

    global.UC = { ajax, toast, debounce, esc, pageData, isAr, showError };
})(window);

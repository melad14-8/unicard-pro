/* =====================================================================
   UniCard Pro – pages/register.js : صفحة التسجيل
   - التبديل بين "طالب" و "صاحب متجر" بدون إعادة تحميل
   - فحص الإيميل مباشرة بـ AJAX (هل هو مستخدم؟)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const typeInput = document.getElementById('reg-type');

    // تبديل نوع الحساب: نخفي ونعطّل (disabled) حقول النوع الآخر حتى لا تُرسل ولا تُفحص
    document.querySelectorAll('[data-type]').forEach((tab) => tab.addEventListener('click', (e) => {
        e.preventDefault();
        const type = tab.dataset.type;
        typeInput.value = type;
        document.querySelectorAll('[data-type]').forEach((t) => {
            t.classList.toggle('is-active', t === tab);
            t.setAttribute('aria-selected', String(t === tab));
        });
        document.querySelectorAll('.reg-part').forEach((p) => {
            const on = p.dataset.part === type;
            p.hidden = !on;
            p.disabled = !on;
        });
        history.replaceState(null, '', type === 'owner' ? '?type=owner' : location.pathname);
    }));

    // فحص الإيميل بعد التوقف عن الكتابة
    const email = document.getElementById('f-email');
    const status = document.getElementById('email-status');
    if (email && status) {
        const check = UC.debounce(async () => {
            if (!email.value || !email.checkValidity()) { status.textContent = ''; return; }
            try {
                const res = await fetch(email.dataset.checkUrl + '?email=' + encodeURIComponent(email.value), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json();
                status.textContent = json.data.message;
                status.className = 'form-text ' + (json.data.available ? 'text-success' : 'text-danger');
                email.setCustomValidity(json.data.available ? '' : json.data.message);
            } catch { status.textContent = ''; }
        }, 450);
        email.addEventListener('input', () => { email.setCustomValidity(''); check(); });
    }
});

/* =====================================================================
   UniCard Pro – pages/student-card.js : رسم بطاقة الطالب (البيانات من JSON داخل الصفحة)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const data = UC.pageData('card-data');
    const el = document.getElementById('member-card');
    if (!data || !el || !window.UCCard) return;
    const card = UCCard.mount(el, data);

    document.getElementById('flip-card')?.addEventListener('click', () => card.flip());

    const copy = document.getElementById('copy-no');
    copy?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(copy.dataset.copy);
            UC.toast('success', copy.dataset.done);
        } catch { /* المتصفح منع النسخ */ }
    });
});

/* =====================================================================
   UniCard Pro – pages/admin-lookup.js : نافذة إضافة/تعديل التصنيفات والجامعات
   نفس النافذة للحالتين: زر "إضافة" يفرغ الحقول، وزر "تعديل" يملؤها من data-row
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('lookupModal');
    if (!modal) return;
    const title = modal.querySelector('#lookupTitle');
    modal.addEventListener('show.bs.modal', (e) => {
        const btn = e.relatedTarget;
        const row = btn && btn.dataset.row ? JSON.parse(btn.dataset.row) : { id: '', name_ar: '', name_en: '', icon: 'bi-tag', city: '' };
        title.textContent = btn && btn.dataset.mode === 'edit' ? title.dataset.edit : title.dataset.new;
        ['id', 'name_ar', 'name_en', 'icon', 'city'].forEach((k) => {
            const input = modal.querySelector(`[name="${k}"]`);
            if (input) { input.value = row[k] ?? ''; input.classList.remove('is-invalid'); }
        });
        updateIcon();
    });
    modal.addEventListener('shown.bs.modal', () => modal.querySelector('[name="name_ar"]').focus());

    // معاينة الأيقونة أثناء الكتابة
    const icon = modal.querySelector('[name="icon"]');
    const preview = document.getElementById('icon-preview');
    function updateIcon() { if (icon && preview) preview.className = 'bi ' + (icon.value || 'bi-tag'); }
    icon?.addEventListener('input', updateIcon);
});

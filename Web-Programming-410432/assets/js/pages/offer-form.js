/* =====================================================================
   UniCard Pro – pages/offer-form.js : معاينة مباشرة لتذكرة العرض أثناء الكتابة
   + منع اختيار تاريخ نهاية قبل تاريخ البداية (Error prevention)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('offer-form');
    if (!form) return;
    const isAr = document.documentElement.lang === 'ar';
    const $ = (id) => document.getElementById(id);
    const bind = (name, target, fallback = '—') => {
        const input = form.querySelector(`[name="${name}"]`);
        if (!input) return;
        const update = () => { $(target).textContent = input.value || fallback; };
        input.addEventListener('input', update);
    };
    bind(isAr ? 'title_ar' : 'title_en', 'pv-title');
    bind('discount_percent', 'pv-discount', '0');
    bind('points', 'pv-points', '0');
    const biz = form.querySelector('[name="business_id"]');
    biz?.addEventListener('change', () => { $('pv-business').textContent = biz.options[biz.selectedIndex].text; });

    const start = form.querySelector('[name="start_date"]');
    const end = form.querySelector('[name="end_date"]');
    const sync = () => { end.min = start.value; };
    start.addEventListener('change', sync);
    sync();
});

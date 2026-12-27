/* =====================================================================
   UniCard Pro – pages/offers.js : البحث المباشر في العروض (AJAX + JSON)
   كل تغيير في الفلاتر → طلب GET إلى api/offers.php?html=1 → نضع النتائج بدون إعادة تحميل الصفحة
   ونحدّث رابط المتصفح (history.replaceState) حتى يمكن مشاركة نتيجة البحث.
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('offer-filters');
    const results = document.getElementById('offers-results');
    const count = document.getElementById('offers-count');
    if (!form || !results) return;
    const apiUrl = form.action.replace(/offers\.php$/, 'api/offers.php');
    let controller = null;

    async function search() {
        const params = new URLSearchParams(new FormData(form));
        [...params.keys()].forEach((k) => { if (!params.get(k)) params.delete(k); });
        history.replaceState(null, '', '?' + params.toString());
        params.set('html', '1');
        if (controller) controller.abort();            // نلغي الطلب السابق إذا ما زال يعمل
        controller = new AbortController();
        results.classList.add('is-loading');
        try {
            const res = await fetch(apiUrl + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal });
            const json = await res.json();
            if (!json.ok) throw new Error(json.message);
            results.innerHTML = json.data.html;
            count.textContent = json.data.label;
            if (window.anime && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                anime.animate(results.querySelectorAll('.up-tickets > div'), { opacity: [0, 1], translateY: [12, 0], duration: 400, delay: anime.stagger(40) });
            }
        } catch (e) {
            if (e.name !== 'AbortError') UC.toast('danger', e.message);
        } finally {
            results.classList.remove('is-loading');
        }
    }

    const debounced = UC.debounce(search, 300);
    form.addEventListener('input', (e) => { if (e.target.name === 'q') debounced(); });
    form.addEventListener('change', (e) => { if (e.target.name !== 'q') search(); });
    form.addEventListener('submit', (e) => { e.preventDefault(); search(); });
});

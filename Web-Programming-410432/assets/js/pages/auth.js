/* =====================================================================
   UniCard Pro – pages/auth.js : صفحات الدخول والتسجيل
   - البطاقة التجريبية + النقشة في الجزء الأيسر
   - أزرار الحسابات التجريبية تملأ الإيميل
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('auth-card');
    if (el && window.UCCard) {
        UCCard.mount(el, {
            name: el.dataset.name, university: el.dataset.university,
            membership: 'UC-' + new Date().getFullYear() + '-0001', level: 'Gold', points: 320, initials: 'UC',
            labels: { title: el.dataset.title, member: el.dataset.member },
        }, { tilt: true });
    }
    const svg = document.getElementById('auth-pattern');
    if (svg && window.UCPatterns) {
        svg.setAttribute('viewBox', '0 0 600 900');
        svg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
        UCPatterns.drawPaths(svg, UCPatterns.rosette({ cx: 520, cy: 120, radius: 260, amp: 22, lobes: 14, copies: 18, shrink: 0.03 }),
            { stroke: '#eb9a2c', 'stroke-opacity': '.12', 'stroke-width': '1' });
        UCPatterns.drawPaths(svg, UCPatterns.waves({ width: 600, height: 900, count: 26, amp: 9, freq: 0.012 }),
            { stroke: '#9cc2a9', 'stroke-opacity': '.06', 'stroke-width': '1' });
    }

    // الحسابات التجريبية (للمناقشة فقط)
    document.querySelectorAll('[data-demo]').forEach((b) => b.addEventListener('click', () => {
        const email = document.getElementById('f-email');
        const pass = document.getElementById('f-password');
        if (email) email.value = b.dataset.demo;
        if (pass) { pass.value = 'Pass@1234'; pass.focus(); }
    }));
});

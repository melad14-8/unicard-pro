/* =====================================================================
   UniCard Pro – pages/home.js : الصفحة الرئيسية
   - رسم البطاقة التجريبية في الـ Hero (من مادة الرسم: membership-card.js)
   - نقشة خلفية SVG (patterns.js)
   - حركة دخول التذاكر والأرقام بـ Anime.js (stagger)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('hero-card');
    if (el && window.UCCard) {
        const d = el.dataset;
        UCCard.mount(el, {
            name: d.name, university: d.university, major: d.major,
            membership: 'UC-' + new Date().getFullYear() + '-0042', level: 'Silver', points: 175, initials: 'SK',
            labels: { title: d.title, member: d.member, scan: d.scan, scanHint: d.scanHint, terms: d.terms, pts: d.pts, flip: d.flip },
        });
    }

    // نقشة خلفية: وردة كبيرة خفيفة خلف الـ Hero
    const bg = document.getElementById('hero-pattern');
    if (bg && window.UCPatterns) {
        bg.setAttribute('viewBox', '0 0 1200 700');
        bg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
        UCPatterns.drawPaths(bg, UCPatterns.rosette({ cx: 1050, cy: 120, radius: 330, amp: 26, lobes: 16, copies: 18, shrink: 0.025 }),
            { stroke: '#285039', 'stroke-opacity': '.07', 'stroke-width': '1.2' });
        UCPatterns.drawPaths(bg, UCPatterns.waves({ width: 1200, height: 700, count: 14, amp: 12, freq: 0.008 }),
            { stroke: '#eb9a2c', 'stroke-opacity': '.06', 'stroke-width': '1' });
    }

    const anime = window.anime;
    if (!anime || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // عدّاد الأرقام في شريط الإحصائيات (Anime.js يحرك قيمة رقمية)
    document.querySelectorAll('[data-count]').forEach((dd) => {
        const obj = { v: 0 };
        anime.animate(obj, { v: +dd.dataset.count, duration: 1400, ease: 'outExpo', delay: 400,
            onUpdate: () => { dd.textContent = Math.round(obj.v); } });
    });

    // التذاكر تظهر بالتتابع (stagger) عند الوصول إليها بالتمرير
    const tickets = document.querySelectorAll('.up-tickets > div');
    if ('IntersectionObserver' in window && tickets.length) {
        tickets.forEach((t) => { t.style.opacity = 0; });
        const io = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                anime.animate(tickets, { opacity: [0, 1], translateY: [24, 0], duration: 700, ease: 'outCubic', delay: anime.stagger(90) });
                io.disconnect();
            }
        }, { threshold: 0.15 });
        io.observe(tickets[0]);
    }
});

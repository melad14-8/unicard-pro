/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   animations/membership-card.js – بطاقة العضوية الرقمية (SVG + Anime.js)
   ---------------------------------------------------------------------
   البطاقة كلها مرسومة بـ SVG (رسومات متجهة Vector) بالكود، بدون صور:
     - الخلفية: تدرج لوني (linearGradient)
     - نقشة الأمان: patterns.js (منحنيات + مصفوفات تحويل من matrix2d.js)
     - الوجه الخلفي: رمز QR مرسوم مربعاً مربعاً (rect) من مكتبة qrcode-generator
   والحركة بمكتبة Anime.js (من محاضرة Animation with Anime.js):
     - رسم خطوط النقشة تدريجياً (SVG line drawing) مع stagger
     - دخول البطاقة (timeline)
     - قلب البطاقة عند الضغط (rotateY)
     - عدّاد النقاط (Anime.js يحرك رقماً عادياً ونحن نكتبه)
     - إمالة البطاقة مع حركة الماوس (تحويل 3D بسيط بـ CSS)

   الاستخدام:
     UCCard.mount(document.getElementById('card'), {
         name, membership, university, major, level, points, photo, qr
     }, { animate: true, flippable: true, tilt: true });

   يعتمد على: matrix2d.js, patterns.js, qrcode.js, anime.umd.min.js (اختياري)
   ===================================================================== */

(function (global) {
    'use strict';

    const P = global.UCPatterns;
    const W = 856, H = 540;                 // نسبة البطاقة البنكية الحقيقية 85.6 × 54 مم
    const LEVEL_COLORS = { Bronze: '#b0703c', Silver: '#a9b5bb', Gold: '#e2b23a' };
    let uid = 0;

    /* ---------------- الوجه الأمامي ---------------- */
    function buildFront(d, id) {
        const svg = P.svgEl('svg', { viewBox: `0 0 ${W} ${H}`, class: 'uc-card__svg', role: 'img', 'aria-label': `${d.name} – ${d.membership}` });

        // 1) التعريفات: التدرج، قصّ الزوايا، قصّ الصورة
        const defs = P.svgEl('defs');
        const grad = P.svgEl('linearGradient', { id: `g${id}`, x1: '0', y1: '0', x2: '1', y2: '1' });
        grad.appendChild(P.svgEl('stop', { offset: '0', 'stop-color': '#264a37' }));
        grad.appendChild(P.svgEl('stop', { offset: '.55', 'stop-color': '#17291f' }));
        grad.appendChild(P.svgEl('stop', { offset: '1', 'stop-color': '#0c1711' }));
        defs.appendChild(grad);
        const shine = P.svgEl('radialGradient', { id: `s${id}`, cx: '.85', cy: '.1', r: '.7' });
        shine.appendChild(P.svgEl('stop', { offset: '0', 'stop-color': '#eb9a2c', 'stop-opacity': '.28' }));
        shine.appendChild(P.svgEl('stop', { offset: '1', 'stop-color': '#eb9a2c', 'stop-opacity': '0' }));
        defs.appendChild(shine);
        const clip = P.svgEl('clipPath', { id: `c${id}` });
        clip.appendChild(P.svgEl('rect', { x: 0, y: 0, width: W, height: H, rx: 34 }));
        defs.appendChild(clip);
        const photoClip = P.svgEl('clipPath', { id: `p${id}` });
        photoClip.appendChild(P.svgEl('rect', { x: 642, y: 262, width: 150, height: 180, rx: 22 }));
        defs.appendChild(photoClip);
        svg.appendChild(defs);

        const root = P.svgEl('g', { 'clip-path': `url(#c${id})` });
        svg.appendChild(root);
        root.appendChild(P.svgEl('rect', { width: W, height: H, fill: `url(#g${id})` }));
        root.appendChild(P.svgEl('rect', { width: W, height: H, fill: `url(#s${id})` }));

        // 2) نقشة الأمان: موجات + وردتان (منحنيات محوّلة بالمصفوفات)
        P.drawPaths(root, P.waves({ width: W, height: H, count: 22, amp: 7, freq: 0.016 }),
            { stroke: '#9cc2a9', 'stroke-opacity': '.10', 'stroke-width': '1', class: 'uc-card__waves' });
        P.drawPaths(root, P.rosette({ cx: 720, cy: 92, radius: 150, amp: 16, lobes: 14, copies: 16, shrink: 0.03 }),
            { stroke: '#eb9a2c', 'stroke-opacity': '.32', 'stroke-width': '1.1', class: 'uc-card__rosette' });
        P.drawPaths(root, P.rosette({ cx: 70, cy: 540, radius: 110, amp: 10, lobes: 10, copies: 10, shrink: 0.04 }),
            { stroke: '#9cc2a9', 'stroke-opacity': '.22', 'stroke-width': '1', class: 'uc-card__rosette' });

        // 3) الشعار والعنوان
        const brand = P.svgEl('g', { transform: 'translate(56 58)' });
        brand.appendChild(P.svgEl('rect', { width: 46, height: 46, rx: 13, fill: '#eb9a2c' }));
        brand.appendChild(P.svgEl('path', { d: 'M13 14v11a10 10 0 0 0 20 0V14', fill: 'none', stroke: '#17291f', 'stroke-width': '5', 'stroke-linecap': 'round' }));
        brand.appendChild(text('UniCard Pro', 62, 22, { size: 26, weight: 700, fill: '#fff' }));
        brand.appendChild(text(d.labels?.title || 'Student Membership', 62, 46, { size: 17, fill: '#9cc2a9' }));
        root.appendChild(brand);

        // 4) الشريحة الذهبية (Chip)
        const chip = P.svgEl('g', { transform: 'translate(58 168)' });
        chip.appendChild(P.svgEl('rect', { width: 78, height: 58, rx: 11, fill: '#e2b23a' }));
        ['M0 20h26M52 20h26M0 38h26M52 38h26', 'M26 0v58M52 0v58'].forEach((dd) =>
            chip.appendChild(P.svgEl('path', { d: dd, stroke: '#a8740f', 'stroke-width': '2', fill: 'none' })));
        root.appendChild(chip);

        // 5) الاسم والجامعة والتخصص
        root.appendChild(text(d.name, 58, 312, { size: 40, weight: 700, fill: '#fff', cls: 'uc-card__name' }));
        root.appendChild(text(d.university || '', 58, 352, { size: 21, fill: '#c8dccf' }));
        if (d.major) root.appendChild(text(d.major, 58, 382, { size: 18, fill: '#7fa58c' }));

        // 6) رقم العضوية
        root.appendChild(text(d.labels?.member || 'MEMBER NO.', 58, 448, { size: 14, fill: '#7fa58c', spacing: 2 }));
        root.appendChild(text(d.membership, 58, 488, { size: 34, weight: 700, fill: '#eb9a2c', spacing: 3, cls: 'uc-card__number' }));

        // 7) الصورة (أو الحروف الأولى)
        root.appendChild(P.svgEl('rect', { x: 638, y: 258, width: 158, height: 188, rx: 25, fill: 'none', stroke: 'rgba(255,255,255,.25)', 'stroke-width': '2' }));
        if (d.photo) {
            const img = P.svgEl('image', { x: 642, y: 262, width: 150, height: 180, href: d.photo, preserveAspectRatio: 'xMidYMid slice', 'clip-path': `url(#p${id})` });
            root.appendChild(img);
        } else {
            root.appendChild(P.svgEl('rect', { x: 642, y: 262, width: 150, height: 180, rx: 22, fill: '#285039' }));
            root.appendChild(text(d.initials || '?', 717, 372, { size: 54, weight: 700, fill: '#9cc2a9', anchor: 'middle' }));
        }

        // 8) المستوى والنقاط
        const lvl = P.svgEl('g', { transform: 'translate(638 462)' });
        lvl.appendChild(P.svgEl('rect', { width: 158, height: 40, rx: 20, fill: LEVEL_COLORS[d.level] || LEVEL_COLORS.Bronze }));
        const pts = text(`${d.level || 'Bronze'} · 0`, 79, 27, { size: 17, weight: 700, fill: d.level === 'Gold' ? '#17291f' : '#fff', anchor: 'middle', cls: 'uc-card__points' });
        lvl.appendChild(pts);
        root.appendChild(lvl);

        return { svg, pointsText: pts };
    }

    /* ---------------- الوجه الخلفي (QR) ---------------- */
    function buildBack(d, id) {
        const svg = P.svgEl('svg', { viewBox: `0 0 ${W} ${H}`, class: 'uc-card__svg' });
        const defs = P.svgEl('defs');
        const clip = P.svgEl('clipPath', { id: `cb${id}` });
        clip.appendChild(P.svgEl('rect', { width: W, height: H, rx: 34 }));
        defs.appendChild(clip);
        svg.appendChild(defs);
        const root = P.svgEl('g', { 'clip-path': `url(#cb${id})` });
        svg.appendChild(root);
        root.appendChild(P.svgEl('rect', { width: W, height: H, fill: '#f4f6f3' }));
        P.drawPaths(root, P.rosette({ cx: 760, cy: 470, radius: 170, amp: 14, lobes: 12, copies: 12 }),
            { stroke: '#285039', 'stroke-opacity': '.12', 'stroke-width': '1' });
        root.appendChild(P.svgEl('rect', { y: 0, width: W, height: 70, fill: '#17291f' }));
        root.appendChild(text('UniCard Pro', 56, 46, { size: 24, weight: 700, fill: '#fff' }));

        // رمز QR: كل خلية "داكنة" = مربع صغير (rect)
        const size = 300, x0 = 56, y0 = 120;
        root.appendChild(P.svgEl('rect', { x: x0 - 16, y: y0 - 16, width: size + 32, height: size + 32, rx: 20, fill: '#fff', stroke: '#dfe6e1' }));
        if (global.qrcode) {
            const qr = global.qrcode(0, 'M');
            qr.addData(d.qr || d.membership);
            qr.make();
            const n = qr.getModuleCount();
            const cell = size / n;
            let path = '';
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < n; c++) {
                    if (qr.isDark(r, c)) {
                        path += `M${(x0 + c * cell).toFixed(2)} ${(y0 + r * cell).toFixed(2)}h${cell.toFixed(2)}v${cell.toFixed(2)}h-${cell.toFixed(2)}z`;
                    }
                }
            }
            root.appendChild(P.svgEl('path', { d: path, fill: '#17291f' }));
        }
        root.appendChild(text(d.labels?.scan || 'Show this code at partner stores', 420, 190, { size: 22, weight: 700, fill: '#17291f' }));
        root.appendChild(text(d.labels?.scanHint || 'or tell them your membership number', 420, 224, { size: 18, fill: '#4b5a51' }));
        root.appendChild(text(d.membership, 420, 290, { size: 36, weight: 700, fill: '#285039', spacing: 3 }));
        root.appendChild(text(d.labels?.terms || 'Personal card · not transferable', 420, 400, { size: 15, fill: '#7c8a81' }));
        return svg;
    }

    /** عنصر نص SVG */
    function text(value, x, y, o = {}) {
        const t = P.svgEl('text', {
            x, y,
            'font-size': o.size || 20,
            'font-weight': o.weight || 400,
            fill: o.fill || '#fff',
            'text-anchor': o.anchor || 'start',
            'letter-spacing': o.spacing || 0,
            direction: 'ltr',
        });
        if (o.cls) t.setAttribute('class', o.cls);
        t.textContent = value;
        return t;
    }

    /* ---------------- التركيب والحركة ---------------- */
    function mount(container, data, opts = {}) {
        const options = { animate: true, flippable: true, tilt: true, ...opts };
        const id = ++uid;
        const anime = global.anime;
        const reduce = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;

        container.classList.add('uc-card');
        container.innerHTML = '';
        const inner = document.createElement('div');
        inner.className = 'uc-card__inner';
        const front = document.createElement('div');
        front.className = 'uc-card__face uc-card__face--front';
        const back = document.createElement('div');
        back.className = 'uc-card__face uc-card__face--back';

        const built = buildFront(data, id);
        front.appendChild(built.svg);
        back.appendChild(buildBack(data, id));
        inner.append(front, back);
        container.appendChild(inner);

        const levelText = (n) => `${data.level || 'Bronze'} · ${Math.round(n)} ${data.labels?.pts || 'pts'}`;
        let flipped = false;

        // ---- قلب البطاقة (rotateY) ----
        function flip() {
            flipped = !flipped;
            if (anime && !reduce) {
                anime.animate(inner, { rotateY: flipped ? 180 : 0, duration: 900, ease: 'outElastic(1, .75)' });
            } else {
                inner.style.transform = `rotateY(${flipped ? 180 : 0}deg)`;
            }
            container.setAttribute('aria-pressed', String(flipped));
        }
        if (options.flippable) {
            container.tabIndex = 0;
            container.setAttribute('role', 'button');
            container.setAttribute('aria-label', data.labels?.flip || 'Flip card');
            container.addEventListener('click', flip);
            container.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); }
            });
        }

        // ---- إمالة مع الماوس: نحسب زاوية حسب موقع المؤشر داخل البطاقة ----
        if (options.tilt && !reduce) {
            container.addEventListener('pointermove', (e) => {
                const r = container.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width - 0.5;   // من -0.5 إلى 0.5
                const py = (e.clientY - r.top) / r.height - 0.5;
                container.style.transform = `perspective(1100px) rotateX(${(-py * 8).toFixed(2)}deg) rotateY(${(px * 10).toFixed(2)}deg)`;
            });
            container.addEventListener('pointerleave', () => { container.style.transform = ''; });
        }

        // ---- حركة الدخول ----
        if (options.animate && anime && !reduce) {
            const paths = container.querySelectorAll('.uc-card__rosette path');
            const drawables = anime.svg.createDrawable(paths);
            const counter = { value: 0 };
            anime.createTimeline({ defaults: { ease: 'outExpo' } })
                .add(container, { opacity: [0, 1], translateY: [30, 0], duration: 900 })
                .add(drawables, { draw: ['0 0', '0 1'], duration: 1400, ease: 'inOutSine', delay: anime.stagger(45) }, '-=600')
                .add(counter, {
                    value: data.points || 0,
                    duration: 1200,
                    modifier: anime.utils.round(0),
                    onUpdate: () => { built.pointsText.textContent = levelText(counter.value); },
                }, '-=1200');
        } else {
            built.pointsText.textContent = levelText(data.points || 0);
        }

        return { flip, element: container };
    }

    global.UCCard = { mount, buildFront, buildBack };
})(window);

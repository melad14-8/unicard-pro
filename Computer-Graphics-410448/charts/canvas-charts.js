/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   charts/canvas-charts.js – رسوم بيانية مرسومة يدوياً على Canvas (بدون مكتبات)
   ---------------------------------------------------------------------
   من محاضرة "JavaScript Computer Graphics: From Basics to Canvas":
     - ctx.fillRect / arc / lineTo / fillText
     - التحويلات ctx.translate / ctx.scale
     - الحركة بـ requestAnimationFrame (الأعمدة تنمو تدريجياً)
   + دعم الشاشات عالية الدقة (devicePixelRatio) حتى تبقى الرسومات حادة.

   الاستخدام في HTML (يبدأ تلقائياً):
     <canvas data-chart="bar"   data-labels='["أ","ب"]' data-values='[3,5]'></canvas>
     <canvas data-chart="donut" data-labels='[...]'     data-values='[...]'></canvas>
     <canvas data-chart="line"  data-labels='[...]'     data-values='[...]'></canvas>
   ===================================================================== */

(function (global) {
    'use strict';

    const PALETTE = ['#285039', '#eb9a2c', '#4a8263', '#2a6390', '#b0703c', '#9cc2a9', '#c97a12', '#7c8a81'];
    const INK = '#4b5a51', LINE = '#e6ece8';
    const FONT = "13px 'IBM Plex Sans Arabic', 'Segoe UI', sans-serif";

    /** تجهيز Canvas بحجم العنصر × دقة الشاشة */
    function setup(canvas, height) {
        const ratio = global.devicePixelRatio || 1;
        const width = canvas.parentElement.clientWidth || 300;
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        const ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);     // مصفوفة تكبير: نرسم بوحدات CSS
        ctx.font = FONT;
        return { ctx, width, height };
    }

    /** دالة تسهيل للحركة: تبدأ سريعة وتتباطأ (easeOutCubic) */
    const ease = (t) => 1 - Math.pow(1 - t, 3);

    /** تشغيل حركة لمدة محددة، draw(progress) تُستدعى كل إطار */
    function animate(draw, duration = 900) {
        const reduce = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) { draw(1); return; }
        const start = performance.now();
        function frame(now) {
            const t = Math.min(1, (now - start) / duration);
            draw(ease(t));
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    /** مستطيل بزوايا دائرية */
    function roundRect(ctx, x, y, w, h, r) {
        r = Math.min(r, Math.abs(w) / 2, Math.abs(h) / 2);
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    /* ---------------- 1) أعمدة أفقية ---------------- */
    function bar(canvas, labels, values) {
        const rtl = document.dir === 'rtl';
        const rowH = 38;
        const { ctx, width, height } = setup(canvas, Math.max(120, labels.length * rowH + 10));
        const max = Math.max(1, ...values);
        const labelW = Math.min(150, width * 0.38);
        const barMax = width - labelW - 50;

        animate((p) => {
            ctx.clearRect(0, 0, width, height);
            labels.forEach((label, i) => {
                const y = i * rowH + 8;
                const w = Math.max(4, (values[i] / max) * barMax * p);
                ctx.fillStyle = INK;
                ctx.textBaseline = 'middle';
                ctx.textAlign = rtl ? 'right' : 'left';
                ctx.fillText(shorten(ctx, label, labelW - 10), rtl ? width : 0, y + 12);
                // مسار الخلفية ثم العمود
                const x0 = rtl ? width - labelW - barMax : labelW;
                ctx.fillStyle = LINE;
                roundRect(ctx, x0, y + 4, barMax, 16, 8); ctx.fill();
                ctx.fillStyle = PALETTE[i % 2 === 0 ? 0 : 2];
                if (i === 0) ctx.fillStyle = '#eb9a2c';
                roundRect(ctx, rtl ? x0 + barMax - w : x0, y + 4, w, 16, 8); ctx.fill();
                // القيمة
                ctx.fillStyle = '#16221b';
                ctx.textAlign = rtl ? 'right' : 'left';
                ctx.fillText(String(Math.round(values[i] * p)), rtl ? x0 - 8 : x0 + barMax + 8, y + 12);
            });
        });
    }

    /* ---------------- 2) دائرة مجوفة (Donut) ---------------- */
    function donut(canvas, labels, values) {
        const { ctx, width, height } = setup(canvas, 220);
        const total = values.reduce((a, b) => a + b, 0) || 1;
        const cx = Math.min(width / 2, 110), cy = height / 2, R = 92, r = 60;
        const rtl = document.dir === 'rtl';
        const centerX = rtl ? width - cx : cx;

        animate((p) => {
            ctx.clearRect(0, 0, width, height);
            let angle = -Math.PI / 2;                         // نبدأ من الأعلى
            values.forEach((v, i) => {
                const slice = (v / total) * Math.PI * 2 * p;
                ctx.beginPath();
                ctx.arc(centerX, cy, R, angle, angle + slice);
                ctx.arc(centerX, cy, r, angle + slice, angle, true);
                ctx.closePath();
                ctx.fillStyle = PALETTE[i % PALETTE.length];
                ctx.fill();
                angle += slice;
            });
            // الرقم في المنتصف
            ctx.fillStyle = '#16221b';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = "700 24px 'IBM Plex Sans Arabic', sans-serif";
            ctx.fillText(String(Math.round(total * p)), centerX, cy - 4);
            ctx.font = FONT;
            // مفتاح الألوان
            const lx = rtl ? 0 : cx * 2 + 20;
            const lw = width - cx * 2 - 20;
            labels.forEach((label, i) => {
                const y = 30 + i * 26;
                if (y > height - 10 || lw < 80) return;
                ctx.fillStyle = PALETTE[i % PALETTE.length];
                roundRect(ctx, rtl ? lx + lw - 12 : lx, y - 6, 12, 12, 3); ctx.fill();
                ctx.fillStyle = INK;
                ctx.textAlign = rtl ? 'right' : 'left';
                ctx.fillText(shorten(ctx, `${label} (${values[i]})`, lw - 22), rtl ? lx + lw - 20 : lx + 20, y);
            });
        });
    }

    /* ---------------- 3) خط زمني (Line) ---------------- */
    function line(canvas, labels, values) {
        const { ctx, width, height } = setup(canvas, 220);
        const pad = { l: 30, r: 14, t: 16, b: 30 };
        const max = Math.max(1, ...values);
        const n = Math.max(1, labels.length - 1);
        const X = (i) => pad.l + (i / n) * (width - pad.l - pad.r);
        const Y = (v) => height - pad.b - (v / max) * (height - pad.t - pad.b);

        animate((p) => {
            ctx.clearRect(0, 0, width, height);
            // خطوط الشبكة
            ctx.strokeStyle = LINE; ctx.lineWidth = 1;
            for (let g = 0; g <= 4; g++) {
                const y = pad.t + (g / 4) * (height - pad.t - pad.b);
                ctx.beginPath(); ctx.moveTo(pad.l, y); ctx.lineTo(width - pad.r, y); ctx.stroke();
            }
            ctx.fillStyle = INK; ctx.textAlign = 'right'; ctx.textBaseline = 'middle';
            ctx.fillText(String(max), pad.l - 6, pad.t);
            ctx.fillText('0', pad.l - 6, height - pad.b);
            // الخط: نرسم حتى نسبة p من النقاط
            const upto = p * n;
            ctx.beginPath();
            values.forEach((v, i) => {
                if (i > upto + 1) return;
                const x = X(Math.min(i, upto)), y = Y(v);
                i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
            });
            ctx.strokeStyle = '#285039'; ctx.lineWidth = 2.5; ctx.lineJoin = 'round'; ctx.stroke();
            // تعبئة متدرجة تحت الخط
            const grad = ctx.createLinearGradient(0, pad.t, 0, height - pad.b);
            grad.addColorStop(0, 'rgba(235,154,44,.28)'); grad.addColorStop(1, 'rgba(235,154,44,0)');
            ctx.lineTo(X(Math.min(values.length - 1, upto)), height - pad.b); ctx.lineTo(X(0), height - pad.b);
            ctx.fillStyle = grad; ctx.fill();
            // النقاط والتسميات
            values.forEach((v, i) => {
                if (i > upto) return;
                ctx.beginPath(); ctx.arc(X(i), Y(v), 4, 0, Math.PI * 2);
                ctx.fillStyle = '#fff'; ctx.fill(); ctx.strokeStyle = '#eb9a2c'; ctx.lineWidth = 2; ctx.stroke();
            });
            ctx.fillStyle = INK; ctx.textAlign = 'center'; ctx.textBaseline = 'top';
            const every = Math.ceil(labels.length / 7);
            labels.forEach((l, i) => { if (i % every === 0) ctx.fillText(l, X(i), height - pad.b + 8); });
        });
    }

    /** قص النص الطويل بحيث يتسع في العرض المتاح */
    function shorten(ctx, s, maxW) {
        s = String(s);
        if (ctx.measureText(s).width <= maxW) return s;
        while (s.length > 1 && ctx.measureText(s + '…').width > maxW) s = s.slice(0, -1);
        return s + '…';
    }

    /** تشغيل كل الرسوم في الصفحة من خصائص data-* */
    function init(root = document) {
        root.querySelectorAll('canvas[data-chart]').forEach((c) => {
            const labels = JSON.parse(c.dataset.labels || '[]');
            const values = JSON.parse(c.dataset.values || '[]').map(Number);
            const type = c.dataset.chart;
            const draw = () => ({ bar, donut, line }[type] || bar)(c, labels, values);
            if (!labels.length) return;
            draw();
            let t;
            global.addEventListener('resize', () => { clearTimeout(t); t = setTimeout(draw, 200); });
        });
    }

    global.UCCharts = { bar, donut, line, init };
    document.addEventListener('DOMContentLoaded', () => {
        // ننتظر تحميل الخط حتى تُقاس النصوص صحيحاً
        (document.fonts ? document.fonts.ready : Promise.resolve()).then(() => init());
    });
})(window);

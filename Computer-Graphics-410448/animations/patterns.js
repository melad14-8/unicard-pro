/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   animations/patterns.js – نقشة الأمان على البطاقة (Guilloché pattern)
   ---------------------------------------------------------------------
   النقشات الدقيقة على العملات والبطاقات الرسمية تُرسم رياضياً:
     1) نرسم منحنى أساسي واحد بمعادلة وسيطية (Parametric curve)
     2) ننسخه عدة مرات، وفي كل نسخة نطبق مصفوفة دوران + تكبير (من matrix2d.js)
   النتيجة: مسارات SVG (vector) تبقى حادة بأي حجم.

   يعتمد على: transformations/matrix2d.js  (UC2D)
   ===================================================================== */

(function (global) {
    'use strict';

    const D = global.UC2D;

    /** تحويل قائمة نقاط إلى نص مسار SVG:  M x y L x y ... Z */
    function pathFromPoints(points, closed = true) {
        return points
            .map(([x, y], i) => `${i === 0 ? 'M' : 'L'}${x.toFixed(1)} ${y.toFixed(1)}`)
            .join('') + (closed ? 'Z' : '');
    }

    /**
     * المنحنى الأساسي: دائرة نصف قطرها متموج
     *     r(t) = R + A · sin(k · t)       ،  t من 0 إلى 2π
     *     x = r · cos t ،  y = r · sin t
     * k = عدد "البتلات"، A = عمق التموج
     */
    function wavyCircle(R, A, k, steps = 360) {
        const pts = [];
        for (let i = 0; i <= steps; i++) {
            const t = (i / steps) * Math.PI * 2;
            const r = R + A * Math.sin(k * t);
            pts.push([r * Math.cos(t), r * Math.sin(t)]);
        }
        return pts;
    }

    /**
     * وردة (Rosette): نسخ المنحنى الأساسي مع دوران تدريجي وتصغير بسيط
     * كل نسخة i:  M = Translate(cx, cy) · Rotate(i·Δθ) · Scale(1 − i·shrink)
     */
    function rosette({ cx, cy, radius = 120, amp = 14, lobes = 12, copies = 14, shrink = 0.035, steps = 360 }) {
        const base = wavyCircle(radius, amp, lobes, steps);
        const step = (Math.PI * 2) / lobes / copies;      // زاوية صغيرة بين النسخ
        const paths = [];
        for (let i = 0; i < copies; i++) {
            const M = D.compose(
                D.translate(cx, cy),
                D.rotate(i * step),
                D.scale(1 - i * shrink)
            );
            paths.push(pathFromPoints(D.applyAll(M, base)));
        }
        return paths;
    }

    /**
     * خطوط متموجة متوازية (للخلفية): موجة جيبية تُزاح عمودياً بمصفوفة Translation
     *     y = A · sin(f · x + phase)
     */
    function waves({ width, height, count = 18, amp = 8, freq = 0.018, steps = 120 }) {
        const base = [];
        for (let i = 0; i <= steps; i++) {
            const x = (i / steps) * width;
            base.push([x, amp * Math.sin(freq * x)]);
        }
        const gap = height / count;
        const paths = [];
        for (let i = 0; i < count; i++) {
            const M = D.compose(D.translate(0, gap * i + gap / 2), D.shear(0, (i % 2 ? 1 : -1) * 0.02));
            paths.push(pathFromPoints(D.applyAll(M, base), false));
        }
        return paths;
    }

    /** إنشاء عنصر SVG بالاسم والخصائص */
    function svgEl(name, attrs = {}) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', name);
        for (const [k, v] of Object.entries(attrs)) {
            el.setAttribute(k, v);
        }
        return el;
    }

    /** رسم مجموعة مسارات داخل <g> */
    function drawPaths(parent, paths, attrs) {
        const g = svgEl('g', { fill: 'none', ...attrs });
        paths.forEach((d) => g.appendChild(svgEl('path', { d })));
        parent.appendChild(g);
        return g;
    }

    global.UCPatterns = { pathFromPoints, wavyCircle, rosette, waves, svgEl, drawPaths };
})(window);

/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   transformations/matrix2d.js – التحويلات الهندسية ثنائية الأبعاد (2D Transformations)
   ---------------------------------------------------------------------
   نستخدم الإحداثيات المتجانسة (Homogeneous coordinates): النقطة (x, y) تصبح [x, y, 1]
   فنستطيع كتابة كل تحويل كمصفوفة 3×3، ونجمع عدة تحويلات بضرب المصفوفات.

       Translation (إزاحة)      Rotation (دوران θ)            Scaling (تكبير)
       | 1  0  tx |              | cosθ  -sinθ  0 |             | sx  0   0 |
       | 0  1  ty |              | sinθ   cosθ  0 |             | 0   sy  0 |
       | 0  0  1  |              |  0      0    1 |             | 0   0   1 |

       Shear (إمالة)            Reflection حول المحور x
       | 1   shx 0 |             | 1   0  0 |
       | shy 1   0 |             | 0  -1  0 |
       | 0   0   1 |             | 0   0  1 |

   الترتيب مهم: M = T · R · S تعني: كبّر أولاً، ثم دوّر، ثم أزح
   (المصفوفة الأقرب للنقطة تُطبق أولاً).

   يُستخدم هذا الملف في:
     - animations/patterns.js       → رسم نقشة الأمان (Guilloché) على البطاقة بتدوير منحنى عدة مرات
     - demos/transformations-2d.html → عرض تفاعلي للتحويلات على Canvas
   ===================================================================== */

(function (global) {
    'use strict';

    /* المصفوفة تُخزن كمصفوفة من 9 أرقام (صفاً بعد صف):
       [a, b, c,
        d, e, f,
        0, 0, 1] */

    /** مصفوفة الوحدة (Identity): لا تغيّر شيئاً */
    function identity() {
        return [1, 0, 0,
                0, 1, 0,
                0, 0, 1];
    }

    /** الإزاحة: تحريك النقطة tx أفقياً و ty عمودياً */
    function translate(tx, ty) {
        return [1, 0, tx,
                0, 1, ty,
                0, 0, 1];
    }

    /** الدوران بزاوية (بالراديان) حول نقطة الأصل (0,0) */
    function rotate(angle) {
        const c = Math.cos(angle);
        const s = Math.sin(angle);
        return [c, -s, 0,
                s,  c, 0,
                0,  0, 1];
    }

    /** التكبير/التصغير: sx أفقياً و sy عمودياً (قيمة سالبة = انعكاس) */
    function scale(sx, sy = sx) {
        return [sx, 0, 0,
                0, sy, 0,
                0,  0, 1];
    }

    /** الإمالة (Shear) */
    function shear(shx, shy = 0) {
        return [1,   shx, 0,
                shy, 1,   0,
                0,   0,   1];
    }

    /** الانعكاس: axis = 'x' أو 'y' */
    function reflect(axis) {
        return axis === 'x' ? scale(1, -1) : scale(-1, 1);
    }

    /**
     * ضرب مصفوفتين 3×3:  C = A · B
     * كل عنصر C[i][j] = مجموع A[i][k] × B[k][j]
     */
    function multiply(A, B) {
        const C = new Array(9).fill(0);
        for (let i = 0; i < 3; i++) {
            for (let j = 0; j < 3; j++) {
                let sum = 0;
                for (let k = 0; k < 3; k++) {
                    sum += A[i * 3 + k] * B[k * 3 + j];
                }
                C[i * 3 + j] = sum;
            }
        }
        return C;
    }

    /** دمج عدة تحويلات بالترتيب المكتوب: compose(T, R, S) = T · R · S */
    function compose(...matrices) {
        return matrices.reduce((acc, m) => multiply(acc, m), identity());
    }

    /** الدوران حول نقطة (cx, cy): أزح للأصل ← دوّر ← أرجع */
    function rotateAround(angle, cx, cy) {
        return compose(translate(cx, cy), rotate(angle), translate(-cx, -cy));
    }

    /** التكبير حول نقطة (cx, cy) */
    function scaleAround(sx, sy, cx, cy) {
        return compose(translate(cx, cy), scale(sx, sy), translate(-cx, -cy));
    }

    /**
     * تطبيق المصفوفة على نقطة:  [x', y', 1] = M · [x, y, 1]
     */
    function apply(M, point) {
        const [x, y] = point;
        return [
            M[0] * x + M[1] * y + M[2],
            M[3] * x + M[4] * y + M[5],
        ];
    }

    /** تطبيق المصفوفة على مجموعة نقاط (مضلع أو منحنى) */
    function applyAll(M, points) {
        return points.map((p) => apply(M, p));
    }

    /** تحويل المصفوفة لصيغة Canvas: ctx.setTransform(a, b, c, d, e, f) */
    function toCanvas(M) {
        return [M[0], M[3], M[1], M[4], M[2], M[5]];
    }

    /** تحويل المصفوفة لصيغة SVG: transform="matrix(a b c d e f)" */
    function toSvg(M) {
        return `matrix(${toCanvas(M).map((n) => +n.toFixed(4)).join(' ')})`;
    }

    /** نص مرتب للمصفوفة (للعرض في صفحة الشرح) */
    function format(M, digits = 2) {
        const f = (n) => (Math.abs(n) < 1e-10 ? 0 : n).toFixed(digits).padStart(7);
        return `| ${f(M[0])} ${f(M[1])} ${f(M[2])} |\n| ${f(M[3])} ${f(M[4])} ${f(M[5])} |\n| ${f(M[6])} ${f(M[7])} ${f(M[8])} |`;
    }

    const deg = (d) => (d * Math.PI) / 180;    // من درجات إلى راديان

    global.UC2D = {
        identity, translate, rotate, scale, shear, reflect,
        multiply, compose, rotateAround, scaleAround,
        apply, applyAll, toCanvas, toSvg, format, deg,
    };
})(window);

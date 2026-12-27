/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   image-processing/filters.js – فلاتر معالجة الصور على مستوى البكسل
   ---------------------------------------------------------------------
   من محاضرة "Digital Images & Image Processing":
     الصورة = شبكة بكسلات، كل بكسل 4 قيم (R, G, B, A) من 0 إلى 255
     ImageData.data مصفوفة واحدة: البكسل (x, y) يبدأ عند  i = (y * width + x) * 4

   نوعان من العمليات:
     1) Point operations       : البكسل الجديد يعتمد على نفس البكسل فقط
        grayscale, brightness, contrast, invert, threshold, sepia, posterize, channel
     2) Neighborhood operations: البكسل الجديد يعتمد على جيرانه (Kernel 3×3)
        blur, sharpen, edge detection (Sobel)
   + 3) Segmentation (تقسيم الصورة): عتبة Otsu التلقائية تفصل الجسم عن الخلفية

   كل دالة تأخذ ImageData وترجع ImageData جديدة (لا تغيّر الأصل).
   ===================================================================== */

(function (global) {
    'use strict';

    /** حصر القيمة بين 0 و 255 */
    const clamp = (v) => (v < 0 ? 0 : v > 255 ? 255 : v);

    /** نسخة جديدة من الصورة (حتى لا نعدّل الأصل) */
    function copy(img) {
        return new ImageData(new Uint8ClampedArray(img.data), img.width, img.height);
    }

    /** الإضاءة (Luminance): العين أكثر حساسية للأخضر، لذلك وزنه أكبر */
    const luminance = (r, g, b) => 0.299 * r + 0.587 * g + 0.114 * b;

    /**
     * قالب للعمليات النقطية: نمر على كل بكسل بحلقة واحدة (كل 4 قيم)
     * fn(r, g, b) ترجع [r, g, b] الجديدة، والشفافية A لا تتغير
     */
    function pointOp(img, fn) {
        const out = copy(img);
        const d = out.data;
        for (let i = 0; i < d.length; i += 4) {
            const [r, g, b] = fn(d[i], d[i + 1], d[i + 2]);
            d[i] = r; d[i + 1] = g; d[i + 2] = b;
        }
        return out;
    }

    /* ======================= 1) Point operations ======================= */

    /** رمادي: نفس قيمة الإضاءة في القنوات الثلاث */
    function grayscale(img) {
        return pointOp(img, (r, g, b) => { const y = luminance(r, g, b); return [y, y, y]; });
    }

    /** السطوع: نضيف نفس المقدار لكل قناة (−255 .. 255) */
    function brightness(img, amount) {
        return pointOp(img, (r, g, b) => [clamp(r + amount), clamp(g + amount), clamp(b + amount)]);
    }

    /**
     * التباين: نبعد القيم عن المنتصف 128 أو نقربها منه
     * factor = 259(c + 255) / (255(259 − c))   ،  c من −255 إلى 255
     */
    function contrast(img, c) {
        const f = (259 * (c + 255)) / (255 * (259 - c));
        return pointOp(img, (r, g, b) => [clamp(f * (r - 128) + 128), clamp(f * (g - 128) + 128), clamp(f * (b - 128) + 128)]);
    }

    /** السالب (Invert): كل قناة = 255 − القيمة */
    function invert(img) {
        return pointOp(img, (r, g, b) => [255 - r, 255 - g, 255 - b]);
    }

    /** العتبة (Threshold): أبيض أو أسود حسب الإضاءة */
    function threshold(img, t = 128) {
        return pointOp(img, (r, g, b) => { const v = luminance(r, g, b) >= t ? 255 : 0; return [v, v, v]; });
    }

    /** بني قديم (Sepia): مزج القنوات بأوزان ثابتة */
    function sepia(img) {
        return pointOp(img, (r, g, b) => [
            clamp(0.393 * r + 0.769 * g + 0.189 * b),
            clamp(0.349 * r + 0.686 * g + 0.168 * b),
            clamp(0.272 * r + 0.534 * g + 0.131 * b),
        ]);
    }

    /** تقليل مستويات الألوان (Posterize) */
    function posterize(img, levels = 4) {
        const step = 255 / (levels - 1);
        const q = (v) => Math.round(Math.round(v / step) * step);
        return pointOp(img, (r, g, b) => [q(r), q(g), q(b)]);
    }

    /** عزل قناة لون واحدة: 'r' أو 'g' أو 'b' */
    function channel(img, name) {
        return pointOp(img, (r, g, b) => [name === 'r' ? r : 0, name === 'g' ? g : 0, name === 'b' ? b : 0]);
    }

    /* ==================== 2) Neighborhood operations ==================== */

    /** الـ Kernels المشهورة (مصفوفات 3×3) */
    const KERNELS = {
        boxBlur:  { k: [1, 1, 1, 1, 1, 1, 1, 1, 1], div: 9 },       // متوسط الجيران
        gaussian: { k: [1, 2, 1, 2, 4, 2, 1, 2, 1], div: 16 },      // متوسط موزون (أنعم)
        sharpen:  { k: [0, -1, 0, -1, 5, -1, 0, -1, 0], div: 1 },   // يبرز الفرق عن الجيران
        edge:     { k: [-1, -1, -1, -1, 8, -1, -1, -1, -1], div: 1 },
        emboss:   { k: [-2, -1, 0, -1, 1, 1, 0, 1, 2], div: 1 },
    };

    /**
     * الالتفاف (Convolution): لكل بكسل نضرب جيرانه الـ 9 في أوزان الـ Kernel ونجمع
     *     out(x,y) = Σ Σ in(x+i, y+j) · k(i, j)  /  div
     * عند حواف الصورة نكرر أقرب بكسل (clamp to edge)
     */
    function convolve(img, kernel, div = 1) {
        const { width: w, height: h, data: src } = img;
        const out = new ImageData(w, h);
        const dst = out.data;
        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                let r = 0, g = 0, b = 0;
                for (let ky = -1; ky <= 1; ky++) {
                    const yy = Math.min(h - 1, Math.max(0, y + ky));
                    for (let kx = -1; kx <= 1; kx++) {
                        const xx = Math.min(w - 1, Math.max(0, x + kx));
                        const i = (yy * w + xx) * 4;
                        const weight = kernel[(ky + 1) * 3 + (kx + 1)];
                        r += src[i] * weight;
                        g += src[i + 1] * weight;
                        b += src[i + 2] * weight;
                    }
                }
                const o = (y * w + x) * 4;
                dst[o] = clamp(r / div);
                dst[o + 1] = clamp(g / div);
                dst[o + 2] = clamp(b / div);
                dst[o + 3] = src[o + 3];
            }
        }
        return out;
    }

    /** تنعيم: نطبق Gaussian عدة مرات حسب القوة (passes) */
    function blur(img, passes = 1) {
        let out = img;
        for (let p = 0; p < passes; p++) out = convolve(out, KERNELS.gaussian.k, KERNELS.gaussian.div);
        return out;
    }

    function sharpen(img) {
        return convolve(img, KERNELS.sharpen.k, 1);
    }

    /**
     * كشف الحواف بطريقة Sobel:
     *   Gx (التغير الأفقي)   = [-1 0 1, -2 0 2, -1 0 1]
     *   Gy (التغير العمودي)  = [-1 -2 -1, 0 0 0, 1 2 1]
     *   قوة الحافة = √(Gx² + Gy²)
     */
    function sobel(img) {
        const gray = grayscale(img);
        const { width: w, height: h, data: src } = gray;
        const out = new ImageData(w, h);
        const dst = out.data;
        const gxK = [-1, 0, 1, -2, 0, 2, -1, 0, 1];
        const gyK = [-1, -2, -1, 0, 0, 0, 1, 2, 1];
        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                let gx = 0, gy = 0;
                for (let ky = -1; ky <= 1; ky++) {
                    const yy = Math.min(h - 1, Math.max(0, y + ky));
                    for (let kx = -1; kx <= 1; kx++) {
                        const xx = Math.min(w - 1, Math.max(0, x + kx));
                        const v = src[(yy * w + xx) * 4];
                        const k = (ky + 1) * 3 + (kx + 1);
                        gx += v * gxK[k];
                        gy += v * gyK[k];
                    }
                }
                const m = clamp(Math.sqrt(gx * gx + gy * gy));
                const o = (y * w + x) * 4;
                dst[o] = dst[o + 1] = dst[o + 2] = m;
                dst[o + 3] = 255;
            }
        }
        return out;
    }

    /* ======================= 3) Segmentation ======================= */

    /** المدرج التكراري (Histogram): كم بكسل لكل قيمة إضاءة 0..255 */
    function histogram(img) {
        const hist = new Array(256).fill(0);
        const d = img.data;
        for (let i = 0; i < d.length; i += 4) {
            hist[Math.round(luminance(d[i], d[i + 1], d[i + 2]))]++;
        }
        return hist;
    }

    /**
     * عتبة Otsu: تختار تلقائياً العتبة التي تفصل البكسلات لمجموعتين (خلفية/جسم)
     * بحيث يكون التباين بين المجموعتين أكبر ما يمكن (Between-class variance):
     *     σ²_B(t) = w₀(t) · w₁(t) · (μ₀(t) − μ₁(t))²
     */
    function otsu(img) {
        const hist = histogram(img);
        const total = img.width * img.height;
        let sum = 0;
        for (let t = 0; t < 256; t++) sum += t * hist[t];
        let sumB = 0, wB = 0, best = 0, bestT = 128;
        for (let t = 0; t < 256; t++) {
            wB += hist[t];                 // عدد بكسلات المجموعة الأولى
            if (wB === 0) continue;
            const wF = total - wB;         // عدد بكسلات المجموعة الثانية
            if (wF === 0) break;
            sumB += t * hist[t];
            const mB = sumB / wB;          // متوسط الأولى
            const mF = (sum - sumB) / wF;  // متوسط الثانية
            const between = wB * wF * (mB - mF) * (mB - mF);
            if (between > best) { best = between; bestT = t; }
        }
        return bestT;
    }

    /** تقسيم تلقائي: تنعيم بسيط (لتقليل الضجيج) ثم عتبة Otsu */
    function segment(img) {
        const smooth = blur(img, 1);
        const t = otsu(smooth);
        const out = threshold(smooth, t);
        out.otsuThreshold = t;
        return out;
    }

    /**
     * تطبيق إعدادات المحرر بالترتيب: سطوع ← تباين ← فلتر
     * settings = { brightness, contrast, filter, strength }
     */
    function pipeline(img, s) {
        let out = img;
        if (s.brightness) out = brightness(out, s.brightness);
        if (s.contrast) out = contrast(out, s.contrast);
        switch (s.filter) {
            case 'grayscale': out = grayscale(out); break;
            case 'sepia':     out = sepia(out); break;
            case 'invert':    out = invert(out); break;
            case 'threshold': out = threshold(out, s.threshold ?? 128); break;
            case 'posterize': out = posterize(out, 4); break;
            case 'blur':      out = blur(out, s.strength || 2); break;
            case 'sharpen':   out = sharpen(out); break;
            case 'edges':     out = sobel(out); break;
            case 'emboss':    out = convolve(out, KERNELS.emboss.k, 1); break;
            case 'segment':   out = segment(out); break;
            case 'red': case 'green': case 'blue': out = channel(out, s.filter[0]); break;
            default: break;
        }
        return out;
    }

    global.UCFilters = {
        clamp, copy, luminance,
        grayscale, brightness, contrast, invert, threshold, sepia, posterize, channel,
        KERNELS, convolve, blur, sharpen, sobel,
        histogram, otsu, segment, pipeline,
    };
})(window);

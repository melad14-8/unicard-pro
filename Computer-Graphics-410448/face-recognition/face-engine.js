/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   face-recognition/face-engine.js – محرك التعرّف على الوجه
   ---------------------------------------------------------------------
   ميزة المشروع المشتركة مع مادة الويب: التحقق من أن حامل البطاقة هو صاحبها.
   مراحل ملف المشروع وكيف نطبقها:

   1) Data collection & preprocessing (جمع البيانات وتجهيزها)
      - نلتقط 5 صور للوجه من الكاميرا (getUserMedia)
      - كشف الوجه (Detection) بنموذج TinyFaceDetector → مربع حول الوجه
      - 68 نقطة معالم (Landmarks) للعيون والأنف والفم → محاذاة الوجه
      - فحص الجودة: وجه واحد فقط، ثقة عالية، حجم كافٍ، في المنتصف، إضاءة مناسبة
      - قص الوجه (Crop) وتصغيره (Resize) وتحويله لرمادي + Histogram equalization للمعاينة

   2) Training & testing (التدريب والاختبار)
      - كل صورة → بصمة (Descriptor) من 128 رقماً بشبكة عصبية (ResNet-34 مدربة مسبقاً)
      - "التدريب" = حساب متوسط البصمات (Centroid) = قالب الطالب
      - الاختبار بطريقة Leave-one-out: نخفي كل صورة بدورها، نحسب القالب من الباقي،
        ونقيس المسافة. إذا كانت أقل من العتبة 0.5 = تعرّف صحيح → نسبة الدقة.

   3) Integration (الدمج في الموقع)
      - تُحفظ البصمة في قاعدة البيانات (students.face_descriptor)
      - صاحب المتجر يوجّه الكاميرا للطالب → بصمة جديدة → السيرفر يقارنها بكل البصمات (1:N)

   المكتبة: face-api.js (مبنية على TensorFlow.js) – تعمل كلها داخل المتصفح.
   ===================================================================== */

(function (global) {
    'use strict';

    const THRESHOLD = 0.5;          // أقصى مسافة لاعتبار الوجهين لنفس الشخص
    let loaded = null;              // Promise تحميل النماذج (مرة واحدة)

    /** تحميل النماذج الثلاثة من مجلد models */
    function load(modelsUrl) {
        if (!global.faceapi) {
            return Promise.reject(new Error('face-api.js is not loaded'));
        }
        if (!loaded) {
            const nets = global.faceapi.nets;
            loaded = Promise.all([
                nets.tinyFaceDetector.loadFromUri(modelsUrl),      // كشف الوجه (سريع وخفيف)
                nets.faceLandmark68Net.loadFromUri(modelsUrl),     // 68 نقطة معالم
                nets.faceRecognitionNet.loadFromUri(modelsUrl),    // البصمة 128 رقماً
            ]).then(warmUp);
        }
        return loaded;
    }

    /**
     * تسخين (Warm-up): أول تشغيل لـ WebGL يترجم برامج كرت الشاشة (Shaders) ويأخذ ثوانٍ،
     * فنشغّل كشفاً على صورة صغيرة فارغة مرة واحدة حتى يكون أول إطار حقيقي سريعاً.
     */
    async function warmUp() {
        const c = document.createElement('canvas');
        c.width = 128; c.height = 128;
        await global.faceapi.detectAllFaces(c, detectorOptions()).withFaceLandmarks().withFaceDescriptors();
    }

    /** خيارات الكاشف: inputSize أصغر = أسرع، scoreThreshold = أقل ثقة مقبولة */
    function detectorOptions() {
        return new global.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
    }

    /** كشف كل الوجوه في صورة/فيديو مع المعالم والبصمات */
    async function detectAll(input) {
        return global.faceapi
            .detectAllFaces(input, detectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptors();
    }

    /* ---------------- الكاميرا ---------------- */
    async function startCamera(video) {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
            audio: false,
        });
        video.srcObject = stream;
        await video.play();
        return stream;
    }

    function stopCamera(video) {
        const stream = video && video.srcObject;
        if (stream) stream.getTracks().forEach((t) => t.stop());
        if (video) video.srcObject = null;
    }

    /* ---------------- المعالجة المسبقة ---------------- */

    /** متوسط الإضاءة داخل مربع الوجه (0..255) */
    function boxBrightness(source, box) {
        const c = document.createElement('canvas');
        c.width = 32; c.height = 32;                 // تصغير كبير يكفي لحساب المتوسط
        const ctx = c.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(source, box.x, box.y, box.width, box.height, 0, 0, 32, 32);
        const d = ctx.getImageData(0, 0, 32, 32).data;
        let sum = 0;
        for (let i = 0; i < d.length; i += 4) sum += 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        return sum / (d.length / 4);
    }

    /**
     * فحص الجودة قبل قبول الصورة كعينة تدريب
     * يرجع { ok, reasons: [...] } والأسباب مفاتيح تترجمها الواجهة
     */
    function quality(detections, source) {
        const reasons = [];
        if (detections.length === 0) return { ok: false, reasons: ['no_face'] };
        if (detections.length > 1) return { ok: false, reasons: ['many_faces'] };

        const det = detections[0].detection;
        const box = det.box;
        const W = source.videoWidth || source.width;
        const H = source.videoHeight || source.height;
        if (det.score < 0.7) reasons.push('low_confidence');
        if (box.width < W * 0.22) reasons.push('too_far');
        const cx = (box.x + box.width / 2) / W, cy = (box.y + box.height / 2) / H;
        if (Math.abs(cx - 0.5) > 0.22 || Math.abs(cy - 0.5) > 0.25) reasons.push('not_centered');
        const light = boxBrightness(source, box);
        if (light < 55) reasons.push('too_dark');
        if (light > 215) reasons.push('too_bright');
        return { ok: reasons.length === 0, reasons, score: det.score, light: Math.round(light) };
    }

    /**
     * قص الوجه وتجهيزه للعرض (Preprocessing preview):
     *  - قص المربع مع هامش 20%
     *  - تصغير إلى size × size
     *  - تحويل رمادي + Histogram equalization (توزيع الإضاءة بالتساوي)
     */
    function cropFace(source, box, size = 112, equalize = true) {
        const m = box.width * 0.2;
        const c = document.createElement('canvas');
        c.width = size; c.height = size;
        const ctx = c.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(source, box.x - m, box.y - m, box.width + 2 * m, box.height + 2 * m, 0, 0, size, size);
        if (equalize) {
            const img = ctx.getImageData(0, 0, size, size);
            ctx.putImageData(equalizeHistogram(img), 0, 0);
        }
        return c;
    }

    /**
     * Histogram equalization على صورة رمادية:
     * نحوّل كل قيمة إضاءة حسب التوزيع التراكمي (CDF) فتنتشر القيم على كامل المدى 0..255
     *     new(v) = (CDF(v) − CDFmin) / (N − CDFmin) × 255
     */
    function equalizeHistogram(img) {
        const d = img.data;
        const n = d.length / 4;
        const hist = new Array(256).fill(0);
        const gray = new Uint8Array(n);
        for (let i = 0, p = 0; i < d.length; i += 4, p++) {
            gray[p] = Math.round(0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]);
            hist[gray[p]]++;
        }
        const cdf = new Array(256);
        let acc = 0;
        for (let v = 0; v < 256; v++) { acc += hist[v]; cdf[v] = acc; }
        const cdfMin = cdf.find((v) => v > 0) || 0;
        for (let i = 0, p = 0; i < d.length; i += 4, p++) {
            const v = Math.round(((cdf[gray[p]] - cdfMin) / Math.max(1, n - cdfMin)) * 255);
            d[i] = d[i + 1] = d[i + 2] = v;
        }
        return img;
    }

    /* ---------------- التدريب والاختبار ---------------- */

    /** المسافة الإقليدية بين بصمتين (128 بعداً) */
    function distance(a, b) {
        let sum = 0;
        for (let i = 0; i < a.length; i++) {
            const d = a[i] - b[i];
            sum += d * d;
        }
        return Math.sqrt(sum);
    }

    /** متوسط مجموعة بصمات (Centroid) */
    function mean(descriptors) {
        const out = new Array(descriptors[0].length).fill(0);
        descriptors.forEach((d) => d.forEach((v, i) => { out[i] += v; }));
        return out.map((v) => v / descriptors.length);
    }

    /**
     * التدريب: القالب = متوسط البصمات
     * الاختبار (Leave-one-out): لكل عينة، قالب من العينات الأخرى ← هل المسافة ≤ العتبة؟
     */
    function train(descriptors, threshold = THRESHOLD) {
        if (descriptors.length < 2) throw new Error('Need at least 2 samples');
        const template = mean(descriptors);
        const toTemplate = descriptors.map((d) => distance(d, template));
        const loo = descriptors.map((d, i) => {
            const others = descriptors.filter((_, j) => j !== i);
            return distance(d, mean(others));
        });
        const correct = loo.filter((d) => d <= threshold).length;
        return {
            descriptor: template.map((v) => +v.toFixed(6)),
            stats: {
                samples: descriptors.length,
                meanDistance: +(toTemplate.reduce((a, b) => a + b, 0) / toTemplate.length).toFixed(3),
                maxDistance: +Math.max(...toTemplate).toFixed(3),
                looDistances: loo.map((d) => +d.toFixed(3)),
                accuracy: Math.round((correct / descriptors.length) * 100),
                threshold,
            },
        };
    }

    /** تحويل المسافة لنسبة تشابه مفهومة للمستخدم (0..100%) */
    function similarity(d, threshold = THRESHOLD) {
        return Math.max(0, Math.min(100, Math.round((1 - d / (threshold * 2)) * 100)));
    }

    /* ---------------- الرسم فوق الفيديو ---------------- */

    /** رسم مربع الوجه والمعالم على Canvas فوق الفيديو */
    function drawOverlay(canvas, video, detections, good) {
        const dims = { width: video.videoWidth, height: video.videoHeight };
        if (!dims.width) return;
        canvas.width = dims.width;
        canvas.height = dims.height;
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        // دليل الإطار في المنتصف (بيضاوي)
        ctx.save();
        ctx.setLineDash([10, 8]);
        ctx.strokeStyle = 'rgba(255,255,255,.55)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.ellipse(dims.width / 2, dims.height / 2, dims.width * 0.2, dims.height * 0.34, 0, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
        detections.forEach((det) => {
            const b = det.detection.box;
            ctx.strokeStyle = good ? '#4ade80' : '#eb9a2c';
            ctx.lineWidth = 3;
            const r = 14;
            // زوايا المربع فقط (شكل "عدسة")
            [[b.x, b.y, 1, 1], [b.x + b.width, b.y, -1, 1], [b.x, b.y + b.height, 1, -1], [b.x + b.width, b.y + b.height, -1, -1]]
                .forEach(([x, y, sx, sy]) => {
                    ctx.beginPath();
                    ctx.moveTo(x, y + sy * r * 2); ctx.lineTo(x, y); ctx.lineTo(x + sx * r * 2, y);
                    ctx.stroke();
                });
            // نقاط المعالم الـ 68
            ctx.fillStyle = good ? 'rgba(74,222,128,.85)' : 'rgba(235,154,44,.85)';
            det.landmarks.positions.forEach((p) => { ctx.beginPath(); ctx.arc(p.x, p.y, 1.6, 0, Math.PI * 2); ctx.fill(); });
        });
    }

    global.UCFace = {
        THRESHOLD, load, detectAll, startCamera, stopCamera,
        quality, cropFace, equalizeHistogram, distance, mean, train, similarity, drawOverlay,
    };
})(window);

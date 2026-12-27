/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   image-processing/photo-editor.js – محرر صورة البطاقة (Mini Image Editor)
   ---------------------------------------------------------------------
   مسار المعالجة (Canvas pixel pipeline) كما في المحاضرة:
     1) تحميل الصورة في المتصفح (FileReader / Image)
     2) رسمها على Canvas (مع قص مربع + تدوير/انعكاس بمصفوفات التحويل)
     3) قراءة البكسلات getImageData()
     4) تعديلها في JavaScript (filters.js)
     5) كتابتها putImageData()
   + المدرج التكراري (Histogram) يُرسم مباشرة
   + قص تلقائي حول الوجه (Object detection) إذا كان face-api متاحاً
   + الحفظ: canvas.toBlob() ثم رفعها للسيرفر (onSave)

   الاستخدام:
     UCPhotoEditor.mount(el, { size: 480, labels, modelsUrl, initialUrl, onSave: (blob) => Promise });
   يعتمد على: filters.js (+ face-engine.js اختياري للقص التلقائي)
   ===================================================================== */

(function (global) {
    'use strict';

    const FX = global.UCFilters;
    const FILTERS = ['none', 'grayscale', 'sepia', 'invert', 'threshold', 'posterize', 'blur', 'sharpen', 'edges', 'emboss', 'segment', 'red', 'green', 'blue'];

    function mount(root, opts) {
        const L = opts.labels || {};
        const SIZE = opts.size || 480;
        const s = { brightness: 0, contrast: 0, filter: 'none', threshold: 128, strength: 2, rotation: 0, flip: false };
        let image = null;          // الصورة الأصلية (Image)
        let crop = null;           // منطقة القص من الصورة الأصلية {x, y, w}
        let base = null;           // ImageData بعد القص والتدوير (قبل الفلاتر)

        root.classList.add('ucpe');
        root.innerHTML = `
          <div class="ucpe__grid">
            <div>
              <div class="ucpe__canvas-wrap">
                <canvas class="ucpe__canvas" width="${SIZE}" height="${SIZE}" aria-label="${L.preview || 'Preview'}"></canvas>
                <label class="ucpe__drop">
                  <input type="file" accept="image/jpeg,image/png,image/webp" hidden>
                  <i class="bi bi-image"></i>
                  <strong>${L.choose || 'Choose a photo'}</strong>
                  <span>${L.chooseHint || 'JPG / PNG – up to 3MB'}</span>
                </label>
              </div>
              <div class="ucpe__tools">
                <button type="button" class="btn btn-sm btn-outline-primary" data-act="file"><i class="bi bi-upload"></i>${L.change || 'Change'}</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-act="rotate" title="${L.rotate || 'Rotate'}"><i class="bi bi-arrow-clockwise"></i></button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-act="flip" title="${L.flip || 'Flip'}"><i class="bi bi-symmetry-vertical"></i></button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-act="face"><i class="bi bi-person-bounding-box"></i>${L.autoCrop || 'Auto face crop'}</button>
                <button type="button" class="btn btn-sm btn-ghost" data-act="compare"><i class="bi bi-eye"></i>${L.compare || 'Hold to compare'}</button>
              </div>
            </div>
            <div class="ucpe__panel">
              <label class="form-label d-flex justify-content-between">${L.brightness || 'Brightness'} <output data-out="brightness">0</output></label>
              <input type="range" class="form-range" min="-100" max="100" value="0" data-set="brightness">
              <label class="form-label d-flex justify-content-between">${L.contrast || 'Contrast'} <output data-out="contrast">0</output></label>
              <input type="range" class="form-range" min="-100" max="100" value="0" data-set="contrast">
              <div class="form-label mt-2">${L.filters || 'Filters'}</div>
              <div class="ucpe__filters">${FILTERS.map((f) => `<button type="button" class="up-chip${f === 'none' ? ' is-active' : ''}" data-filter="${f}">${(L.f && L.f[f]) || f}</button>`).join('')}</div>
              <div class="ucpe__extra" data-for="threshold" hidden>
                <label class="form-label d-flex justify-content-between">${L.threshold || 'Threshold'} <output data-out="threshold">128</output></label>
                <input type="range" class="form-range" min="0" max="255" value="128" data-set="threshold">
              </div>
              <div class="ucpe__extra" data-for="blur" hidden>
                <label class="form-label d-flex justify-content-between">${L.strength || 'Strength'} <output data-out="strength">2</output></label>
                <input type="range" class="form-range" min="1" max="6" value="2" data-set="strength">
              </div>
              <p class="ucpe__info up-faint" data-info dir="ltr"></p>
              <div class="form-label mt-2">${L.histogram || 'Histogram'}</div>
              <canvas class="ucpe__hist" width="512" height="110"></canvas>
              <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-accent flex-grow-1" data-act="save" disabled><i class="bi bi-check2"></i>${L.save || 'Save as card photo'}</button>
                <button type="button" class="btn btn-ghost" data-act="reset">${L.reset || 'Reset'}</button>
              </div>
            </div>
          </div>`;

        const $ = (q) => root.querySelector(q);
        const canvas = $('.ucpe__canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const fileInput = $('input[type=file]');
        const info = $('[data-info]');

        /* ---- 1) تحميل الصورة ---- */
        function loadUrl(url) {
            const img = new Image();
            img.onload = () => {
                image = img;
                const side = Math.min(img.width, img.height);       // قص مربع من المنتصف
                crop = { x: (img.width - side) / 2, y: (img.height - side) / 2, w: side };
                s.rotation = 0; s.flip = false;
                root.classList.add('has-image');
                $('[data-act="save"]').disabled = false;
                rebuildBase();
            };
            img.src = url;
        }
        fileInput.addEventListener('change', () => {
            const file = fileInput.files[0];
            if (!file) return;
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { info.textContent = L.badType || 'Unsupported file'; return; }
            const reader = new FileReader();
            reader.onload = () => loadUrl(reader.result);
            reader.readAsDataURL(file);
        });
        $('[data-act="file"]').addEventListener('click', () => fileInput.click());

        /* ---- 2) الرسم على Canvas مع التحويلات الهندسية ----
           نطبق: إزاحة للمنتصف ← دوران ← انعكاس ← إزاحة عكسية (حول مركز الصورة) */
        function rebuildBase() {
            ctx.save();
            ctx.clearRect(0, 0, SIZE, SIZE);
            ctx.translate(SIZE / 2, SIZE / 2);
            ctx.rotate((s.rotation * Math.PI) / 180);
            ctx.scale(s.flip ? -1 : 1, 1);
            ctx.translate(-SIZE / 2, -SIZE / 2);
            ctx.drawImage(image, crop.x, crop.y, crop.w, crop.w, 0, 0, SIZE, SIZE);
            ctx.restore();
            base = ctx.getImageData(0, 0, SIZE, SIZE);            // 3) قراءة البكسلات
            render();
        }

        /* ---- 4 + 5) تطبيق الفلاتر وكتابة النتيجة ---- */
        let raf = 0;
        function render() {
            if (!base) return;
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => {
                const t0 = performance.now();
                const out = FX.pipeline(base, s);
                ctx.putImageData(out, 0, 0);
                drawHistogram(out);
                const ms = Math.round(performance.now() - t0);
                info.textContent = `${SIZE}×${SIZE} = ${(SIZE * SIZE).toLocaleString()} px · ${ms} ms`
                    + (out.otsuThreshold !== undefined ? ` · Otsu t = ${out.otsuThreshold}` : '');
            });
        }

        /* ---- المدرج التكراري: عمود لكل قيمة إضاءة 0..255 ---- */
        function drawHistogram(img) {
            const hc = $('.ucpe__hist');
            const h = hc.getContext('2d');
            const hist = FX.histogram(img);
            const max = Math.max(...hist);
            h.clearRect(0, 0, hc.width, hc.height);
            const grad = h.createLinearGradient(0, 0, hc.width, 0);
            grad.addColorStop(0, '#17291f'); grad.addColorStop(1, '#eb9a2c');
            h.fillStyle = grad;
            // مقياس لوغاريتمي: حتى لا يطغى عمود واحد كبير (مثل الأسود في صورة الحواف) على الباقي
            const logMax = Math.log(max + 1);
            hist.forEach((v, i) => {
                const bh = (Math.log(v + 1) / logMax) * (hc.height - 4);
                h.fillRect(i * 2, hc.height - bh, 2, bh);
            });
        }

        /* ---- عناصر التحكم ---- */
        root.querySelectorAll('[data-set]').forEach((input) => {
            input.addEventListener('input', () => {
                s[input.dataset.set] = +input.value;
                $(`[data-out="${input.dataset.set}"]`).textContent = input.value;
                render();
            });
        });
        root.querySelectorAll('[data-filter]').forEach((b) => {
            b.addEventListener('click', () => {
                s.filter = b.dataset.filter;
                root.querySelectorAll('[data-filter]').forEach((x) => x.classList.toggle('is-active', x === b));
                root.querySelectorAll('.ucpe__extra').forEach((x) => { x.hidden = x.dataset.for !== s.filter; });
                render();
            });
        });
        $('[data-act="rotate"]').addEventListener('click', () => { if (!image) return; s.rotation = (s.rotation + 90) % 360; rebuildBase(); });
        $('[data-act="flip"]').addEventListener('click', () => { if (!image) return; s.flip = !s.flip; rebuildBase(); });

        // الضغط المطوّل يعرض الأصل (قبل الفلاتر) للمقارنة
        const cmp = $('[data-act="compare"]');
        const showOriginal = () => { if (base) ctx.putImageData(base, 0, 0); };
        cmp.addEventListener('pointerdown', showOriginal);
        ['pointerup', 'pointerleave'].forEach((ev) => cmp.addEventListener(ev, render));

        $('[data-act="reset"]').addEventListener('click', () => {
            Object.assign(s, { brightness: 0, contrast: 0, filter: 'none', threshold: 128, strength: 2 });
            root.querySelectorAll('[data-set]').forEach((i) => { i.value = s[i.dataset.set]; $(`[data-out="${i.dataset.set}"]`).textContent = i.value; });
            root.querySelectorAll('[data-filter]').forEach((x) => x.classList.toggle('is-active', x.dataset.filter === 'none'));
            root.querySelectorAll('.ucpe__extra').forEach((x) => { x.hidden = true; });
            if (image) { const side = Math.min(image.width, image.height); crop = { x: (image.width - side) / 2, y: (image.height - side) / 2, w: side }; s.rotation = 0; s.flip = false; rebuildBase(); }
        });

        /* ---- القص التلقائي حول الوجه (Object detection) ---- */
        $('[data-act="face"]').addEventListener('click', async (e) => {
            if (!image) return;
            if (!global.UCFace || !opts.modelsUrl) { info.textContent = L.noFaceLib || 'Face detection not available'; return; }
            const b = e.currentTarget;
            b.classList.add('is-loading');
            try {
                await global.UCFace.load(opts.modelsUrl);
                const dets = await global.UCFace.detectAll(image);
                if (!dets.length) { info.textContent = L.noFace || 'No face found'; return; }
                // أكبر وجه في الصورة
                const box = dets.map((d) => d.detection.box).sort((a, c) => c.width * c.height - a.width * a.height)[0];
                const side = Math.min(Math.max(box.width, box.height) * 2.1, image.width, image.height);
                const cx = box.x + box.width / 2, cy = box.y + box.height / 2.2;
                crop = {
                    x: Math.min(Math.max(0, cx - side / 2), image.width - side),
                    y: Math.min(Math.max(0, cy - side / 2), image.height - side),
                    w: side,
                };
                rebuildBase();
                info.textContent = (L.faceFound || 'Face found') + ` (${Math.round(dets[0].detection.score * 100)}%)`;
            } catch (err) {
                info.textContent = err.message;
            } finally { b.classList.remove('is-loading'); }
        });

        /* ---- الحفظ: تحويل Canvas لملف JPEG ورفعه ---- */
        $('[data-act="save"]').addEventListener('click', (e) => {
            const b = e.currentTarget;
            b.classList.add('is-loading');
            canvas.toBlob(async (blob) => {
                try { await opts.onSave(blob); } finally { b.classList.remove('is-loading'); }
            }, 'image/jpeg', 0.9);
        });

        if (opts.initialUrl) loadUrl(opts.initialUrl);
        return { canvas };
    }

    global.UCPhotoEditor = { mount };
})(window);

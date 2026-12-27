/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   face-recognition/enroll.js – واجهة تسجيل وجه الطالب (جمع ← تدريب ← اختبار ← حفظ)
   ---------------------------------------------------------------------
   الاستخدام (صفحة الطالب student/face.php):
     UCFaceEnroll.mount(document.getElementById('face-enroll'), {
         modelsUrl: '.../face-recognition/models',
         samples: 5,
         labels: {...},                       // نصوص الواجهة باللغة الحالية
         onSave: (descriptor, samples, stats) => Promise   // يحفظها الموقع عبر AJAX
     });
   يعتمد على: face-api.js + face-engine.js
   ===================================================================== */

(function (global) {
    'use strict';

    const F = global.UCFace;

    function mount(root, opts) {
        const L = opts.labels || {};
        const target = opts.samples || 5;
        const state = { running: false, auto: false, descriptors: [], lastCapture: 0, result: null };

        root.classList.add('ucf');
        root.innerHTML = `
          <div class="ucf__steps" aria-hidden="true">
            <span class="is-active" data-step="1"><b>1</b>${L.stepCamera || 'Camera'}</span>
            <span data-step="2"><b>2</b>${L.stepCollect || 'Collect'}</span>
            <span data-step="3"><b>3</b>${L.stepTrain || 'Train & test'}</span>
            <span data-step="4"><b>4</b>${L.stepSave || 'Save'}</span>
          </div>
          <div class="ucf__grid">
            <div class="ucf__stage">
              <video class="ucf__video" playsinline muted></video>
              <canvas class="ucf__overlay"></canvas>
              <div class="ucf__placeholder">
                <i class="bi bi-person-bounding-box"></i>
                <p>${L.intro || ''}</p>
                <button type="button" class="btn btn-accent" data-act="start"><i class="bi bi-camera-video"></i>${L.start || 'Start camera'}</button>
              </div>
              <div class="ucf__status" role="status" aria-live="polite"></div>
            </div>
            <div class="ucf__side">
              <div class="ucf__count"><strong>0</strong> / ${target} <span>${L.samples || 'samples'}</span></div>
              <div class="up-progress mb-3"><span style="width:0%"></span></div>
              <div class="ucf__thumbs"></div>
              <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="button" class="btn btn-primary" data-act="auto" disabled><i class="bi bi-magic"></i>${L.auto || 'Auto capture'}</button>
                <button type="button" class="btn btn-outline-primary" data-act="capture" disabled><i class="bi bi-camera"></i>${L.capture || 'Capture'}</button>
                <button type="button" class="btn btn-ghost" data-act="reset" disabled><i class="bi bi-arrow-counterclockwise"></i>${L.reset || 'Reset'}</button>
              </div>
              <div class="ucf__result" hidden></div>
            </div>
          </div>`;

        const $ = (s) => root.querySelector(s);
        const video = $('.ucf__video'), overlay = $('.ucf__overlay'), status = $('.ucf__status');
        const btn = (a) => root.querySelector(`[data-act="${a}"]`);

        function setStep(n) {
            root.querySelectorAll('.ucf__steps span').forEach((s) => {
                const k = +s.dataset.step;
                s.classList.toggle('is-active', k === n);
                s.classList.toggle('is-done', k < n);
            });
        }
        function say(text, type = '') { status.textContent = text; status.className = 'ucf__status' + (type ? ' is-' + type : ''); }
        function reasonText(r) { return (L.reasons && L.reasons[r]) || r; }

        /* ---- 1) تشغيل الكاميرا وتحميل النماذج ---- */
        btn('start').addEventListener('click', async () => {
            btn('start').classList.add('is-loading');
            try {
                say(L.loading || 'Loading models…');
                await F.load(opts.modelsUrl);
                await F.startCamera(video);
                $('.ucf__placeholder').hidden = true;
                root.classList.add('is-live');
                ['auto', 'capture'].forEach((a) => { btn(a).disabled = false; });
                state.running = true;
                setStep(2);
                loop();
            } catch (e) {
                say((L.cameraError || 'Camera error') + ' (' + e.message + ')', 'error');
            } finally {
                btn('start').classList.remove('is-loading');
            }
        });

        /* ---- حلقة الكشف: كل إطار نكشف الوجه ونرسم الإطار ونفحص الجودة ---- */
        let busy = false;
        async function loop() {
            if (!state.running) return;
            if (!busy && video.readyState >= 2) {
                busy = true;
                try {
                    const dets = await F.detectAll(video);
                    const q = F.quality(dets, video);
                    F.drawOverlay(overlay, video, dets, q.ok);
                    state.last = { dets, q };
                    if (state.descriptors.length < target) {
                        say(q.ok ? (L.ready || 'Good – hold still') : reasonText(q.reasons[0]), q.ok ? 'ok' : 'warn');
                        // الالتقاط التلقائي: عينة كل 700ms إذا كانت الجودة جيدة
                        if (state.auto && q.ok && performance.now() - state.lastCapture > 700) addSample();
                    }
                } finally { busy = false; }
            }
            requestAnimationFrame(loop);
        }

        /* ---- 2) إضافة عينة (Data collection) ---- */
        function addSample() {
            const last = state.last;
            if (!last || !last.q.ok || state.descriptors.length >= target) return;
            const det = last.dets[0];
            state.descriptors.push(Array.from(det.descriptor));
            state.lastCapture = performance.now();
            // صورة مصغرة بعد المعالجة (قص + رمادي + Equalization)
            const thumb = F.cropFace(video, det.detection.box, 96, true);
            thumb.className = 'ucf__thumb';
            thumb.title = `score ${last.q.score.toFixed(2)} · light ${last.q.light}`;
            $('.ucf__thumbs').appendChild(thumb);
            const n = state.descriptors.length;
            $('.ucf__count strong').textContent = n;
            $('.up-progress span').style.width = (n / target) * 100 + '%';
            btn('reset').disabled = false;
            if (n >= target) finishCollecting();
        }
        btn('capture').addEventListener('click', () => {
            if (!state.last || !state.last.q.ok) { say(reasonText(state.last ? state.last.q.reasons[0] : 'no_face'), 'warn'); return; }
            addSample();
        });
        btn('auto').addEventListener('click', () => {
            state.auto = !state.auto;
            btn('auto').classList.toggle('btn-accent', state.auto);
        });

        /* ---- 3) التدريب والاختبار ---- */
        function finishCollecting() {
            state.auto = false;
            ['auto', 'capture'].forEach((a) => { btn(a).disabled = true; });
            setStep(3);
            say(L.training || 'Training…', 'ok');
            const result = F.train(state.descriptors, opts.threshold || F.THRESHOLD);
            state.result = result;
            const s = result.stats;
            const box = $('.ucf__result');
            box.hidden = false;
            box.innerHTML = `
              <h4><i class="bi bi-graph-up"></i>${L.testTitle || 'Test results'}</h4>
              <dl>
                <div><dt>${L.accuracy || 'Accuracy (leave-one-out)'}</dt><dd>${s.accuracy}%</dd></div>
                <div><dt>${L.meanDistance || 'Mean distance'}</dt><dd>${s.meanDistance}</dd></div>
                <div><dt>${L.maxDistance || 'Max distance'}</dt><dd>${s.maxDistance}</dd></div>
                <div><dt>${L.threshold || 'Threshold'}</dt><dd>${s.threshold}</dd></div>
              </dl>
              <div class="ucf__bars">${s.looDistances.map((d) => `<span style="--h:${Math.min(100, (d / (s.threshold * 1.6)) * 100)}%" class="${d <= s.threshold ? 'ok' : 'bad'}" title="${d}"></span>`).join('')}<i style="--t:${(1 / 1.6) * 100}%"></i></div>
              <p class="up-faint mt-2 mb-3">${L.testHint || ''}</p>
              <button type="button" class="btn btn-accent w-100" data-act="save" ${s.accuracy < 60 ? 'disabled' : ''}><i class="bi bi-shield-check"></i>${L.save || 'Save face ID'}</button>
              ${s.accuracy < 60 ? `<p class="text-danger small mt-2 mb-0">${L.lowAccuracy || ''}</p>` : ''}`;
            box.querySelector('[data-act="save"]').addEventListener('click', save);
            say(L.trained || 'Done', 'ok');
        }

        /* ---- 4) الحفظ ---- */
        async function save(e) {
            const b = e.currentTarget;
            b.classList.add('is-loading');
            try {
                await opts.onSave(state.result.descriptor, state.descriptors.length, state.result.stats);
                setStep(5);
                stop();
                say(L.saved || 'Saved', 'ok');
                b.disabled = true;
                b.innerHTML = `<i class="bi bi-check2-circle"></i>${L.saved || 'Saved'}`;
            } catch (err) {
                say(err.message || 'Error', 'error');
            } finally { b.classList.remove('is-loading'); }
        }

        /* ---- إعادة ---- */
        btn('reset').addEventListener('click', () => {
            state.descriptors = []; state.result = null;
            $('.ucf__thumbs').innerHTML = '';
            $('.ucf__count strong').textContent = '0';
            $('.up-progress span').style.width = '0%';
            $('.ucf__result').hidden = true;
            btn('reset').disabled = true;
            if (state.running) { ['auto', 'capture'].forEach((a) => { btn(a).disabled = false; }); setStep(2); }
        });

        function stop() {
            state.running = false;
            F.stopCamera(video);
            root.classList.remove('is-live');
        }
        global.addEventListener('beforeunload', stop);
        return { stop };
    }

    global.UCFaceEnroll = { mount };
})(window);

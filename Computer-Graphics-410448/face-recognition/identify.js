/* =====================================================================
   UniCard Pro – Computer Graphics (410448)
   face-recognition/identify.js – التعرّف على الطالب أمام الكاميرا (1:N)
   ---------------------------------------------------------------------
   صاحب المتجر يفتح الكاميرا:
     1) نكشف الوجه في كل إطار ونفحص الجودة
     2) عندما نحصل على 3 إطارات جيدة متتالية نأخذ متوسط بصماتها (أكثر ثباتاً من إطار واحد)
     3) نرسل البصمة للسيرفر (onDescriptor) فيقارنها بكل بصمات الطلاب المفعّلين
     4) نعرض النتيجة: الاسم + نسبة التشابه، أو "غير معروف"
   الاستخدام (صفحة owner/redeem.php):
     UCFaceIdentify.mount(el, { modelsUrl, labels, onDescriptor: (d) => Promise<result>, onMatch: (result) => {} });
   ===================================================================== */

(function (global) {
    'use strict';

    const F = global.UCFace;

    function mount(root, opts) {
        const L = opts.labels || {};
        const state = { running: false, frames: [], waiting: false };

        root.classList.add('ucf', 'ucf--identify');
        root.innerHTML = `
          <div class="ucf__stage">
            <video class="ucf__video" playsinline muted></video>
            <canvas class="ucf__overlay"></canvas>
            <div class="ucf__placeholder">
              <i class="bi bi-person-video3"></i>
              <p>${L.intro || ''}</p>
              <button type="button" class="btn btn-accent" data-act="start"><i class="bi bi-camera-video"></i>${L.start || 'Start camera'}</button>
            </div>
            <div class="ucf__status" role="status" aria-live="polite"></div>
            <div class="ucf__scan" aria-hidden="true"></div>
          </div>
          <div class="d-flex gap-2 mt-3">
            <button type="button" class="btn btn-outline-primary" data-act="again" hidden><i class="bi bi-arrow-repeat"></i>${L.again || 'Scan again'}</button>
            <button type="button" class="btn btn-ghost" data-act="stop" hidden><i class="bi bi-stop-circle"></i>${L.stop || 'Stop'}</button>
          </div>`;

        const $ = (s) => root.querySelector(s);
        const video = $('.ucf__video'), overlay = $('.ucf__overlay'), status = $('.ucf__status');
        const say = (t, type = '') => { status.textContent = t; status.className = 'ucf__status' + (type ? ' is-' + type : ''); };

        $('[data-act="start"]').addEventListener('click', async (e) => {
            e.currentTarget.classList.add('is-loading');
            try {
                say(L.loading || 'Loading…');
                await F.load(opts.modelsUrl);
                await F.startCamera(video);
                $('.ucf__placeholder').hidden = true;
                $('[data-act="stop"]').hidden = false;
                root.classList.add('is-live', 'is-scanning');
                state.running = true;
                loop();
            } catch (err) {
                say((L.cameraError || 'Camera error') + ' (' + err.message + ')', 'error');
            } finally { e.currentTarget.classList.remove('is-loading'); }
        });

        let busy = false;
        async function loop() {
            if (!state.running) return;
            if (!busy && !state.waiting && video.readyState >= 2) {
                busy = true;
                try {
                    const dets = await F.detectAll(video);
                    const q = F.quality(dets, video);
                    F.drawOverlay(overlay, video, dets, q.ok);
                    if (q.ok) {
                        state.frames.push(Array.from(dets[0].descriptor));
                        say(L.hold || 'Hold still…', 'ok');
                        if (state.frames.length >= 3) await submit();
                    } else {
                        state.frames = [];
                        say((L.reasons && L.reasons[q.reasons[0]]) || q.reasons[0], 'warn');
                    }
                } finally { busy = false; }
            }
            requestAnimationFrame(loop);
        }

        async function submit() {
            state.waiting = true;
            root.classList.remove('is-scanning');
            const descriptor = F.mean(state.frames).map((v) => +v.toFixed(6));
            state.frames = [];
            say(L.matching || 'Matching…');
            try {
                const result = await opts.onDescriptor(descriptor);
                if (result && result.matched) {
                    say(`${L.matched || 'Matched'}: ${result.full_name} (${F.similarity(result.distance)}%)`, 'ok');
                    if (opts.onMatch) opts.onMatch(result);
                } else {
                    say(L.unknown || 'Unknown face', 'error');
                }
            } catch (err) {
                say(err.message || 'Error', 'error');
            }
            $('[data-act="again"]').hidden = false;
        }

        $('[data-act="again"]').addEventListener('click', () => {
            state.waiting = false;
            root.classList.add('is-scanning');
            $('[data-act="again"]').hidden = true;
        });

        function stop() {
            state.running = false;
            F.stopCamera(video);
            root.classList.remove('is-live', 'is-scanning');
            $('.ucf__placeholder').hidden = false;
            $('[data-act="stop"]').hidden = true;
            $('[data-act="again"]').hidden = true;
            overlay.getContext('2d').clearRect(0, 0, overlay.width, overlay.height);
            say('');
        }
        $('[data-act="stop"]').addEventListener('click', stop);
        global.addEventListener('beforeunload', () => F.stopCamera(video));
        return { stop };
    }

    global.UCFaceIdentify = { mount };
})(window);

/* =====================================================================
   UniCard Pro – pages/owner-redeem.js : تسجيل استخدام عرض (صاحب المتجر)
   ---------------------------------------------------------------------
   الخطوة 1: التعرف على الطالب
     - برقم العضوية → GET api/student-lookup.php
     - بالوجه       → identify.js (مادة الرسم) يحسب البصمة → POST api/face-identify.php
                       → إذا تطابق نبحث عن بطاقته برقم العضوية
   الخطوة 2: اختيار العرض ثم التأكيد → POST api/redeem.php (sp_redeem_offer)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const cfg = UC.pageData('redeem-data');
    if (!cfg) return;
    const L = cfg.labels;
    const result = document.getElementById('student-result');
    const redeemBtn = document.getElementById('redeem-btn');
    const hint = document.getElementById('redeem-hint');
    const input = document.getElementById('membership_no');
    const state = { student: null, method: 'number', distance: null };
    let identifier = null;

    /* ---------- التبديل بين الطريقتين ---------- */
    document.querySelectorAll('[data-mode]').forEach((tab) => tab.addEventListener('click', () => {
        const mode = tab.dataset.mode;
        document.querySelectorAll('[data-mode]').forEach((t) => {
            t.classList.toggle('is-active', t === tab);
            t.setAttribute('aria-selected', String(t === tab));
        });
        document.querySelectorAll('[data-pane]').forEach((p) => { p.hidden = p.dataset.pane !== mode; });
        if (mode === 'face' && !identifier && window.UCFaceIdentify) {
            identifier = UCFaceIdentify.mount(document.getElementById('face-identify'), {
                modelsUrl: cfg.modelsUrl,
                labels: L,
                onDescriptor: (descriptor) => UC.ajax(cfg.identifyUrl, { method: 'POST', data: { descriptor } }),
                onMatch: (match) => lookup(match.membership_no, 'face', match.distance),
            });
        }
        if (mode === 'number') { identifier?.stop(); input.focus(); }
    }));

    /* ---------- البحث برقم العضوية ---------- */
    document.getElementById('lookup-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const no = input.value.trim().toUpperCase();
        if (!/^UC-\d{4}-\d{4}$/.test(no)) {
            input.classList.add('is-invalid');
            UC.toast('warning', L.badNumber);
            return;
        }
        input.classList.remove('is-invalid');
        lookup(no, 'number', null);
    });
    // كتابة الشرطات تلقائياً: UC20260001 → UC-2026-0001
    input.addEventListener('input', () => {
        const raw = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (/^UC\d{4,8}$/.test(raw)) input.value = 'UC-' + raw.slice(2, 6) + (raw.length > 6 ? '-' + raw.slice(6) : '');
    });

    async function lookup(no, method, distance) {
        try {
            const s = await UC.ajax(cfg.lookupUrl + '?membership_no=' + encodeURIComponent(no));
            state.student = s; state.method = method; state.distance = distance;
            input.value = s.membership_no;
            renderStudent(s);
        } catch (e) {
            state.student = null;
            result.hidden = false;
            result.innerHTML = `<div class="alert alert-danger mb-0"><i class="bi bi-x-octagon"></i><div>${UC.esc(e.message)}</div></div>`;
            update();
        }
    }

    /* ---------- بطاقة الطالب المختصرة ---------- */
    function renderStudent(s) {
        const avatar = s.photo ? `<img src="${UC.esc(s.photo)}" alt="">` : UC.esc(s.initials);
        const verified = state.method === 'face'
            ? `<span class="up-status up-status--face"><i class="bi bi-person-bounding-box"></i>${UC.esc(L.verifiedFace)} · ${UC.esc(L.similarity)} ${window.UCFace ? UCFace.similarity(state.distance) : ''}%</span>`
            : `<span class="up-status"><i class="bi bi-123"></i>${UC.esc(L.verifiedNumber)}</span>`;
        result.hidden = false;
        result.innerHTML = `
          <div class="up-found ${s.active ? '' : 'is-inactive'}">
            <span class="up-avatar up-avatar--lg">${avatar}</span>
            <div class="up-found__body">
              <strong>${UC.esc(s.full_name)}</strong>
              <span class="up-ltr up-faint">${UC.esc(s.membership_no)}</span>
              <small class="up-muted">${UC.esc(s.university)} · ${UC.esc(s.major)}</small>
              <div class="d-flex flex-wrap gap-2 mt-2">
                <span class="up-level level-${UC.esc(s.level.toLowerCase())}">${UC.esc(s.level_label)} · ${s.points} ${UC.esc(L.points)}</span>
                ${verified}
              </div>
              ${s.active ? '' : `<div class="text-danger small mt-2"><i class="bi bi-slash-circle me-1"></i>${UC.esc(L.inactive)} (${UC.esc(s.status_label)})</div>`}
              ${!s.has_face && state.method === 'number' ? `<div class="up-faint small mt-1"><i class="bi bi-info-circle me-1"></i>${UC.esc(L.noFace)}</div>` : ''}
            </div>
          </div>`;
        if (window.anime) anime.animate(result.firstElementChild, { opacity: [0, 1], translateY: [10, 0], duration: 400, ease: 'outCubic' });
        update();
    }

    function update() {
        const offer = document.querySelector('input[name="offer_id"]:checked');
        redeemBtn.disabled = !(state.student && state.student.active && offer);
        hint.hidden = !redeemBtn.disabled;
    }
    document.querySelectorAll('input[name="offer_id"]').forEach((r) => r.addEventListener('change', update));

    /* ---------- التأكيد ---------- */
    const modal = new bootstrap.Modal(document.getElementById('successModal'));
    redeemBtn.addEventListener('click', async () => {
        const offer = document.querySelector('input[name="offer_id"]:checked');
        if (!state.student || !offer) return;
        redeemBtn.classList.add('is-loading');
        try {
            const r = await UC.ajax(cfg.redeemUrl, {
                method: 'POST',
                data: { membership_no: state.student.membership_no, offer_id: +offer.value, verify_method: state.method, face_distance: state.distance },
            });
            document.getElementById('success-title').textContent = r.full_name;
            document.getElementById('success-text').textContent = r.message;
            document.getElementById('success-meta').innerHTML =
                `<span class="up-level level-${UC.esc(r.level.toLowerCase())}">${UC.esc(L.level)}: ${UC.esc(r.level_label)}</span>`
              + `<span class="up-status">${UC.esc(L.uses)} ${UC.esc(r.uses)}</span>`
              + `<span class="up-status up-status--active">${r.total_points} ${UC.esc(L.points)}</span>`;
            modal.show();
            if (window.anime) anime.animate('.up-success-mark', { scale: [0.4, 1], rotate: [-30, 0], duration: 700, ease: 'outElastic(1, .6)' });
        } catch (e) {
            UC.toast('danger', e.message, 6000);
        } finally {
            redeemBtn.classList.remove('is-loading');
        }
    });

    // الطالب التالي: تفريغ النتيجة
    document.getElementById('next-student').addEventListener('click', () => {
        state.student = null;
        result.hidden = true;
        result.innerHTML = '';
        input.value = '';
        update();
        input.focus();
    });
});

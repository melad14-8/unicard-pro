/* =====================================================================
   UniCard Pro – pages/student-face.js : تسجيل بصمة الوجه
   الواجهة والتدريب من مادة الرسم (enroll.js)، وهنا الحفظ والحذف عبر api/face.php
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const cfg = UC.pageData('face-data');
    const el = document.getElementById('face-enroll');
    if (!cfg || !el) return;

    if (window.UCFaceEnroll) {
        UCFaceEnroll.mount(el, {
            modelsUrl: cfg.modelsUrl,
            samples: cfg.samples,
            threshold: cfg.threshold,
            labels: cfg.labels,
            onSave: async (descriptor, samples, stats) => {
                const data = await UC.ajax(cfg.saveUrl, { method: 'POST', data: { action: 'save', descriptor, samples, stats } });
                UC.toast('success', data.message);
                setTimeout(() => location.reload(), 1500);
            },
        });
    }

    // حذف البصمة (بعد تأكيد)
    const del = document.getElementById('face-delete');
    del?.addEventListener('click', async () => {
        if (!confirm(del.dataset.confirmText)) return;
        try {
            const data = await UC.ajax(cfg.saveUrl, { method: 'POST', data: { action: 'delete' } });
            UC.toast('success', data.message);
            setTimeout(() => location.reload(), 1000);
        } catch (e) { UC.toast('danger', e.message); }
    });
});

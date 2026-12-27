/* =====================================================================
   UniCard Pro – pages/student-profile.js : محرر صورة البطاقة
   المحرر نفسه من مادة الرسم (photo-editor.js)، وهنا فقط الرفع للسيرفر بـ AJAX (FormData)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const cfg = UC.pageData('editor-data');
    const el = document.getElementById('photo-editor');
    if (!cfg || !el || !window.UCPhotoEditor) return;

    UCPhotoEditor.mount(el, {
        size: 480,
        labels: cfg.labels,
        modelsUrl: cfg.modelsUrl,
        initialUrl: cfg.initialUrl,
        onSave: async (blob) => {
            const form = new FormData();
            form.append('photo', blob, 'card-photo.jpg');
            try {
                const data = await UC.ajax(cfg.uploadUrl, { method: 'POST', data: form });
                UC.toast('success', data.message);
                const avatar = document.getElementById('profile-avatar');
                if (avatar) avatar.innerHTML = `<img src="${UC.esc(data.url)}" alt="">`;
            } catch (e) {
                UC.toast('danger', e.message);
            }
        },
    });
});

<?php
/**
 * UniCard Pro – api/photo.php : رفع صورة البطاقة بعد تعديلها في محرر الصور
 * multipart/form-data: photo (ملف JPEG من canvas.toBlob)
 * الحماية: التحقق من النوع الحقيقي (finfo) وليس الاسم، الحجم، أنها صورة فعلاً (getimagesize)،
 * اسم عشوائي جديد، والمجلد لا يشغّل PHP (uploads/.htaccess).
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');
if (!is_post()) {
    Json::error('Method not allowed', 405);
}
Csrf::verify();

$file = $_FILES['photo'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    Json::error(t('photo.upload_error'), 422);
}
if ($file['size'] > config('uploads.max_bytes')) {
    Json::error(t('photo.too_big'), 422);
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$info = @getimagesize($file['tmp_name']);
if (!in_array($mime, config('uploads.allowed_mime'), true) || $info === false) {
    Json::error(t('photo.bad_type'), 422);
}

$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
$studentId = (int) Auth::id();
$name = $studentId . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
$relative = config('uploads.photos_dir') . '/' . $name;
$target = PROJECT_ROOT . '/' . $relative;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    Json::error(t('photo.upload_error'), 500);
}

// حذف الصورة القديمة (إن وجدت) بعد نجاح الحفظ في قاعدة البيانات
$old = StudentModel::card($studentId)['photo_path'] ?? null;
StudentModel::setPhoto($studentId, $relative);
if ($old && str_starts_with($old, config('uploads.photos_dir') . '/') && is_file(PROJECT_ROOT . '/' . $old)) {
    @unlink(PROJECT_ROOT . '/' . $old);
}

Json::ok(['message' => t('photo.saved'), 'url' => url($relative)]);

<?php
/**
 * UniCard Pro – api/face.php : حفظ أو حذف بصمة وجه الطالب
 * POST { action: "save", descriptor: [128], samples: 5, stats: {...} }
 * POST { action: "delete" }
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');
if (!is_post()) {
    Json::error('Method not allowed', 405);
}
Csrf::verify();

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$studentId = (int) Auth::id();

if (($body['action'] ?? '') === 'delete') {
    StudentModel::saveFace($studentId, null, 0);
    Json::ok(['message' => t('face.deleted')]);
}

$descriptor = $body['descriptor'] ?? null;
$samples = (int) ($body['samples'] ?? 0);
if (!is_array($descriptor) || count($descriptor) !== 128 || array_filter($descriptor, fn ($v) => !is_numeric($v))) {
    Json::error(t('face.bad_descriptor'), 422);
}
if ($samples < (int) config('face.min_samples') || $samples > 20) {
    Json::error(t('face.few_samples', ['n' => config('face.min_samples')]), 422);
}

StudentModel::saveFace($studentId, array_map(fn ($v) => round((float) $v, 6), $descriptor), $samples);
Json::ok(['message' => t('face.saved')]);

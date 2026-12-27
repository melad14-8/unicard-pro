<?php
/**
 * UniCard Pro – api/face-identify.php : التعرّف على وجه الطالب (1:N) في السيرفر
 * body: { descriptor: [128 رقماً] } → أقرب طالب + المسافة + هل تطابق
 * المقارنة نفسها في StudentModel::identifyFace (مسافة إقليدية).
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
if (!is_post()) {
    Json::error('Method not allowed', 405);
}
Csrf::verify();

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$descriptor = $body['descriptor'] ?? null;
if (!is_array($descriptor) || count($descriptor) !== 128 || array_filter($descriptor, fn ($v) => !is_numeric($v))) {
    Json::error(t('face.bad_descriptor'), 422);
}

$match = StudentModel::identifyFace(array_map('floatval', $descriptor));
if (!$match) {
    Json::ok(['matched' => false, 'message' => t('face.no_enrolled')]);
}
Json::ok($match + ['threshold' => (float) config('face.match_threshold')]);

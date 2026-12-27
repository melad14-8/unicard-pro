<?php
/**
 * UniCard Pro – api/redeem.php : تسجيل استخدام عرض (AJAX POST + JSON)
 * body: { membership_no, offer_id, verify_method: number|face, face_distance }
 * كل الفحوصات داخل sp_redeem_offer (Transaction)، والأخطاء 500xx تُترجم لرسالة.
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
if (!is_post()) {
    Json::error('Method not allowed', 405);
}
Csrf::verify();

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$no = strtoupper(trim((string) ($body['membership_no'] ?? '')));
$offerId = filter_var($body['offer_id'] ?? null, FILTER_VALIDATE_INT);
$method = ($body['verify_method'] ?? 'number') === 'face' ? 'face' : 'number';
$distance = isset($body['face_distance']) ? (float) $body['face_distance'] : null;

if (!preg_match('/^UC-\d{4}-\d{4}$/', $no)) {
    Json::error(t('redeem.bad_number'), 422);
}
if (!$offerId) {
    Json::error(t('redeem.choose_offer'), 422);
}
if ($method === 'face' && ($distance === null || $distance < 0 || $distance > 1)) {
    $method = 'number';
    $distance = null;
}

try {
    $row = BusinessModel::redeem((int) Auth::id(), $no, (int) $offerId, $method, $distance);
} catch (PDOException $e) {
    Json::error(Database::userMessage($e), 422);
}

Json::ok([
    'message'      => t('redeem.success', ['name' => $row['full_name'], 'points' => $row['points_earned']]),
    'full_name'    => $row['full_name'],
    'points'       => (int) $row['points_earned'],
    'total_points' => (int) $row['total_points'],
    'level'        => $row['level'],
    'level_label'  => t('levels.' . $row['level']),
    'uses'         => (int) $row['uses_now'] . ' / ' . (int) $row['max_uses'],
]);

<?php
/**
 * UniCard Pro – api/student-lookup.php : صاحب المتجر يبحث عن بطاقة طالب برقم العضوية
 * GET ?membership_no=UC-2026-0001 → بيانات البطاقة الأساسية (بدون إيميل أو هاتف)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');

$no = strtoupper(input('membership_no'));
if (!preg_match('/^UC-\d{4}-\d{4}$/', $no)) {
    Json::error(t('redeem.bad_number'), 422);
}
$card = StudentModel::findByMembership($no);
if (!$card) {
    Json::error(t('db.50020'), 404);
}
Json::ok([
    'membership_no' => $card['membership_no'],
    'full_name'     => $card['full_name'],
    'university'    => localized($card, 'university'),
    'major'         => $card['major'],
    'photo'         => photo_url($card['photo_path']),
    'initials'      => initials($card['full_name']),
    'level'         => $card['level'],
    'level_label'   => t('levels.' . $card['level']),
    'points'        => (int) $card['points'],
    'active'        => $card['student_status'] === 'active' && $card['account_status'] === 'active',
    'status_label'  => t('status.' . $card['student_status']),
    'has_face'      => (bool) $card['has_face'],
]);

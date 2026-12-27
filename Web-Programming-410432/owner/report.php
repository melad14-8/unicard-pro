<?php
/**
 * UniCard Pro – owner/report.php : تقرير متجر بين تاريخين (sp_business_report – 3 نتائج)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
$ownerId = (int) Auth::id();
$businesses = BusinessModel::forOwner($ownerId);

$businessId = input_int('business') ?? (int) ($businesses[0]['business_id'] ?? 0);
$from = input('from', date('Y-m-d', strtotime('-30 days')));
$to = input('to', date('Y-m-d'));
$valid = fn ($d) => ($x = DateTime::createFromFormat('!Y-m-d', $d)) && $x->format('Y-m-d') === $d;
if (!$valid($from)) { $from = date('Y-m-d', strtotime('-30 days')); }
if (!$valid($to) || $to < $from) { $to = date('Y-m-d'); }

$report = ['offers' => [], 'daily' => [], 'top' => []];
if ($businessId) {
    try {
        $report = BusinessModel::report($ownerId, $businessId, $from, $to);
    } catch (PDOException $e) {
        Session::flash('danger', Database::userMessage($e));
    }
}

// تعبئة الأيام الفارغة بصفر حتى يظهر الرسم البياني متصلاً
$daily = array_column($report['daily'], 'uses', 'day');
$days = [];
for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
    $key = date('Y-m-d', $d);
    $days[date('d/m', $d)] = (int) ($daily[$key] ?? 0);
}

View::render('owner/report', [
    'title'      => t('nav.reports'),
    'businesses' => $businesses,
    'businessId' => $businessId,
    'from'       => $from,
    'to'         => $to,
    'report'     => $report,
    'days'       => $days,
    'scripts'    => [graphics('charts/canvas-charts.js')],
], 'dashboard');

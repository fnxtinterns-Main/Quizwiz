<?php
/**
 * QuizWiz Secure Lead Downloader
 * Protected via ADMIN_EXPORT_KEY in .env (submitted via POST or X-Export-Key header) + rate limit.
 */
require_once __DIR__ . '/includes/config.php';

header('X-Robots-Tag: noindex, nofollow', true);
header('Cache-Control: no-store, no-cache, must-revalidate');

$secretKey = defined('ADMIN_EXPORT_KEY') ? ADMIN_EXPORT_KEY : '';
if ($secretKey === '') {
    http_response_code(503);
    echo '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:48px 24px;text-align:center;background:#F8FAFC;color:#0F172A;">'
       . '<div style="max-width:440px;margin:0 auto;background:#fff;padding:32px;border-radius:12px;border:1px solid #E2E8F0;">'
       . '<h2 style="color:#DC2626;margin-top:0;">Export Disabled</h2>'
       . '<p style="color:#64748B;font-size:14px;">ADMIN_EXPORT_KEY is not configured in <code>.env</code>.</p>'
       . '</div></body></html>';
    exit;
}

$reqKey = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reqKey = trim((string)($_POST['export_key'] ?? ''));
}
if ($reqKey === '' && !empty($_SERVER['HTTP_X_EXPORT_KEY'])) {
    $reqKey = trim((string)$_SERVER['HTTP_X_EXPORT_KEY']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $reqKey === '') {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>QuizWiz Lead Export</title></head>'
       . '<body style="font-family:Arial,sans-serif;padding:48px 24px;background:#F8FAFC;color:#0F172A;">'
       . '<div style="max-width:420px;margin:0 auto;background:#fff;padding:32px;border-radius:12px;border:1px solid #E2E8F0;box-shadow:0 4px 6px rgba(0,0,0,0.05);">'
       . '<h2 style="color:#1B2559;margin-top:0;">QuizWiz Lead Export</h2>'
       . '<form method="POST" action="/admin-export">'
       . '<label style="display:block;font-size:14px;font-weight:600;margin-bottom:8px;">Admin Export Key</label>'
       . '<input type="password" name="export_key" required style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:8px;margin-bottom:16px;box-sizing:border-box;">'
       . '<button type="submit" style="width:100%;padding:12px;background:#1B2559;color:#fff;border:0;border-radius:8px;font-weight:700;cursor:pointer;">Download Leads CSV</button>'
       . '</form></div></body></html>';
    exit;
}

if (!check_rate_limit('admin_export', 5, 60)) {
    http_response_code(429);
    echo '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:48px 24px;text-align:center;"><h3>Too many export attempts. Please wait a minute.</h3></body></html>';
    exit;
}

if ($reqKey === '' || !hash_equals($secretKey, $reqKey)) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:48px 24px;text-align:center;background:#F8FAFC;color:#0F172A;">'
       . '<div style="max-width:440px;margin:0 auto;background:#fff;padding:32px;border-radius:12px;border:1px solid #E2E8F0;">'
       . '<h2 style="color:#DC2626;margin-top:0;">Access Denied</h2>'
       . '<p style="color:#64748B;font-size:14px;">Invalid admin export key.</p>'
       . '</div></body></html>';
    exit;
}

$file = __DIR__ . '/data/leads.csv';
if (!file_exists($file)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:48px;text-align:center;"><h3>No leads recorded yet.</h3></body></html>';
    exit;
}

$filename = 'quizwiz_leads_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF";
readfile($file);
exit;

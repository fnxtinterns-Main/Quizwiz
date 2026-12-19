<?php
/**
 * Shared User Registration API Endpoint (Website + Mobile App)
 */

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input = [];
if (is_string($rawBody) && trim($rawBody) !== '' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
} else {
    $input = $_POST;
}

$requireConsent = (($input['action'] ?? '') === 'enroll_student');
$result = process_quizwiz_registration($input, $requireConsent);

http_response_code((int)($result['http'] ?? 200));
unset($result['http'], $result['silent_bot']);
echo json_encode($result, JSON_UNESCAPED_SLASHES);

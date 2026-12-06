<?php
declare(strict_types=1);

/**
 * Mock HTTP endpoint for SMS integration tests only.
 * Never used by production code; SMS_TEST_BASE is enabled only in APP_ENV=local.
 */
$headers = function_exists('getallheaders') ? getallheaders() : [];
$body = (string) file_get_contents('php://input');
$entry = [
    'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    'path' => (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH),
    'headers' => $headers,
    'body' => $body,
];
$log = (string) (getenv('MOCK_LOG') ?: '');
if ($log !== '') {
    file_put_contents($log, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
}

header('Content-Type: application/json; charset=utf-8');
$path = $entry['path'];

if (str_ends_with($path, '/BaseServiceNumber')) {
    http_response_code(200);
    echo json_encode(['Value' => '1234567890123456', 'StrRetStatus' => 'ارسال موفق']);
    exit;
}

if (str_ends_with($path, '/SendSMS')) {
    http_response_code(200);
    echo json_encode(['RetStatus' => 1, 'Value' => '1234567890123456']);
    exit;
}

if (str_ends_with($path, '/v1/api/send')) {
    http_response_code(200);
    echo json_encode(['meta' => ['status' => true, 'message' => 'ok'], 'data' => ['message_outbox_ids' => ['mock-message-1']]]);
    exit;
}

http_response_code(200);
echo json_encode(['ok' => true, 'data' => ['id' => 'mock-message-1']]);

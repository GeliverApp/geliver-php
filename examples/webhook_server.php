<?php
// Run with: php -S 127.0.0.1:3000 examples/webhook_server.php
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
} else {
    require __DIR__ . '/../src/Webhooks.php';
}

use Geliver\Webhooks;

if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/webhooks/geliver' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(404); echo 'not found'; return;
    }
    // Verify the signed bytes before decoding JSON.
    $raw = file_get_contents('php://input');
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $secret = getenv('GELIVER_WEBHOOK_SECRET');
    if ($raw === false || !Webhooks::verify($raw, $headers, secret: $secret === false ? null : $secret)) {
        http_response_code(401);
        echo 'invalid';
        return;
    }
    $deliveryId = array_change_key_case($headers)['x-geliver-delivery-id'];
    // Insert $deliveryId under a unique key and apply the update in one DB transaction.
    // A committed duplicate gets 2xx. Roll back transient failures and return 5xx.
    try {
        $payload = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        http_response_code(400);
        return;
    }
    if (($payload['event'] ?? '') === 'TRACK_UPDATED') {
        $url = $payload['data']['trackingUrl'] ?? '';
        $number = $payload['data']['trackingNumber'] ?? '';
        error_log("Tracking update: {$deliveryId} {$url} {$number}");
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
}

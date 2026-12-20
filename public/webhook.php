<?php

require_once __DIR__ . '/../functions.php';

// Приймаємо тільки POST-запити
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Webhook: POST only');
}

// Перевіряємо секрет webhook
$secret = $_SERVER[
    'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'
] ?? '';

if (!hash_equals(WEBHOOK_SECRET, $secret)) {
    http_response_code(403);
    exit;
}

// Отримуємо та декодуємо JSON
$json = file_get_contents('php://input');
$update = json_decode($json, true);

if (!is_array($update)) {
    http_response_code(400);
    exit;
}

$message = $update['message'] ?? null;

// Працюємо тільки з повідомленнями в особистому чаті
if (!$message ||
    ($message['chat']['type'] ?? '') !== 'private') {
    exit('OK');
}

$chatId = $message['chat']['id'];
$text = $message['text'] ?? '';

try {
    sendMessage($chatId, 'Ви написали: ' . $text);
} catch (Throwable $e) {
    error_log('Помилка обробки повідомлення');
    http_response_code(500);
    exit;
}

echo 'OK';
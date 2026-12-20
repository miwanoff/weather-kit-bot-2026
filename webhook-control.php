<?php

require_once __DIR__ . '/functions.php';

$action = $argv[1] ?? '';

try {
    switch ($action) {
        case 'set':
            $url = rtrim($argv[2] ?? '', '/');

            if (!str_starts_with($url, 'https://')) {
                exit("Вкажіть HTTPS-адресу тунелю\n");
            }

            $result = telegram('setWebhook', [
                'url' => $url . '/webhook.php',
                'secret_token' => WEBHOOK_SECRET,
                'allowed_updates' => ['message'],
                'max_connections' => 1
            ]);
            break;

        case 'info':
            $result = telegram('getWebhookInfo');
            break;

        case 'delete':
            $result = telegram('deleteWebhook');
            break;

        default:
            exit("Команди: set, info, delete\n");
    }

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
} catch (Throwable $e) {
    echo "Не вдалося виконати запит. Перевірте налаштування.\n";
}
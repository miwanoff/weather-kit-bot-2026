<?php

require_once __DIR__ . '/config.php';

function requestJson($url, $data = null)
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode($data, JSON_UNESCAPED_UNICODE)
        );
    }

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false || $status < 200 || $status >= 300) {
        throw new RuntimeException('Помилка HTTP-запиту');
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException('Некоректна JSON-відповідь');
    }

    return $result;
}

function telegram($method, $data = [])
{
    $url = 'https://api.telegram.org/bot'
         . BOT_TOKEN . '/' . $method;

    $result = requestJson($url, $data);

    if (empty($result['ok'])) {
        throw new RuntimeException('Помилка Telegram Bot API');
    }

    return $result;
}

function sendMessage($chatId, $text, $keyboard = null)
{
    $data = [
        'chat_id' => $chatId,
        'text' => $text
    ];

    if ($keyboard !== null) {
        $data['reply_markup'] = $keyboard;
    }

    return telegram('sendMessage', $data);
}
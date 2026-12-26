<?php

require_once __DIR__ . '/config.php';

function requestJson($url, $data = null) 
{
    $ch = curl_init($url); 
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, 
        CURLOPT_CONNECTTIMEOUT => 5, 
        CURLOPT_TIMEOUT        => 10, 
    ]);
    
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POST, true); 
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json', 
        ]); 
        curl_setopt(
            $ch, 
            CURLOPT_POSTFIELDS, 
            json_encode($data, JSON_UNESCAPED_UNICODE)
        );
    }
    
    $response = curl_exec($ch); 
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE); 
    
    curl_close($ch);
    
    if ($response === false || $status < 200 || $status >= 300) {
        throw new RuntimeException('Помилка HTTP-запиту');
    }
    
    $result = json_decode($response, true);
    
    if (! is_array($result)) {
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
        'text'    => $text, 
    ];
    
    if ($keyboard !== null) {
        $data['reply_markup'] = $keyboard;
    }
    
    return telegram('sendMessage', $data);
}

function getAnswer($text) 
{
    $text = mb_strtolower(trim($text), 'UTF-8'); 
    $text = rtrim($text, "!? ."); 
    
    $answers = [
        'привіт'      => [
            'Привіт! 👋', 
            'Вітаю! Радий тебе бачити!', 
            'О, привіт! Як настрій?', 
        ], 
        'добрий день' => [
            'Вітаю!', 
            'Гарного дня!', 
        ], 
        'як справи'   => [
            'Чудово! А в тебе?', 
            'Все добре! Готовий до нових запитань.', 
        ], 
        'хто ти'      => [
            'Я WeatherBot, твій помічник.', 
        ], 
        'що ти вмієш' => [
            'Можу спілкуватися та показувати меню.', 
        ], 
        'дякую'       => [
            'Будь ласка!', 
            'Радий допомогти!', 
            'Звертайся ще!', 
        ], 
        'бувай'       => [
            'До нових зустрічей!', 
            'Гарного дня!', 
        ], 
    ];
    
    if (isset($answers[$text])) {
        $variants = $answers[$text];
        
        return $variants[array_rand($variants)];
    }
    
    return 'Вибач, я поки не знаю відповіді.';
}

function mainMenu() 
{
    return [
        'keyboard'        => [
            ['🌤 Погода', '💬 Як справи?'], 
            ['🤖 Хто ти?', 'ℹ️ Допомога'], 
        ], 
        'resize_keyboard' => true, 
    ];
}

function weatherMenu() 
{ 
    // return [
    //     'keyboard' => [
    //         ['Київ', 'Харків'],
    //         ['Львів', 'Одеса'],
    //         ['← Головне меню']
    //     ],
    //     'resize_keyboard' => true
    // ];
    return [
        'keyboard'        => [
            ['Київ', 'Харків'], 
            ['Львів', 'Одеса'], 
            [
                [
                    'text'             => '📍 Моя геолокація', 
                    'request_location' => true, 
                ], 
            ], 
            ['← Головне меню'], 
        ], 
        'resize_keyboard' => true, 
    ];

}

function getWeather($lat, $lon) 
{
    if (! is_numeric($lat) || ! is_numeric($lon) || 
        $lat < -90 || $lat > 90 || 
        $lon < -180 || $lon > 180) {
        throw new RuntimeException('Некоректні координати');
    }
    
    $params = [
        'lat'   => round((float) $lat, 2), 
        'lon'   => round((float) $lon, 2), 
        'appid' => WEATHER_API_KEY, 
        'units' => 'metric', 
        'lang'  => 'ua', 
    ]; 
    
    $url = 'https://api.openweathermap.org/data/2.5/weather?'
    . http_build_query($params); 
    
    $weather = requestJson($url);
    
    if ((int) ($weather['cod'] ?? 0) !== 200 || 
        ! isset(
            $weather['main']['temp'], 
            $weather['main']['feels_like'], 
            $weather['main']['humidity'], 
            $weather['wind']['speed'], 
            $weather['weather'][0]['description']
        )) {
        throw new RuntimeException('Дані погоди недоступні');
    }
    
    return $weather;
}

function formatWeather($weather, $place) 
{
    $temperature = $weather['main']['temp']; 
    $feelsLike   = $weather['main']['feels_like']; 
    $humidity    = $weather['main']['humidity']; 
    $wind        = $weather['wind']['speed']; 
    $description = $weather['weather'][0]['description']; 
    
    $tip = getWeatherTip($weather);
    
    return "🌤 Погода: {$place}\n\n"
        . "{$description}\n\n"
        . "🌡 Температура: {$temperature} °C\n"
        . "🧥 Відчувається як: {$feelsLike} °C\n"
        . "💧 Вологість: {$humidity} %\n"
        . "💨 Вітер: {$wind} м/с\n\n"
        . "💡 Порада: {$tip}\n\n"; 
    //  . "Дані: OpenWeather — https://openweathermap.org/";
}

function sendWeather($chatId, $lat, $lon, $place) 
{
    try { 
        $weather = getWeather($lat, $lon); 
        $text    = formatWeather($weather, $place);
    } catch (RuntimeException $e) {
        error_log('Не вдалося отримати дані OpenWeather'); 
        
        sendMessage(
            $chatId, 
            'Не вдалося отримати погоду. Спробуй пізніше.', 
            weatherMenu()
        );
        return;
    }
    
    $icon = $weather['weather'][0]['icon'] ?? '';
    
    if (preg_match('/^[0-9]{2}[dn]$/', $icon)) {
        try {
            telegram('sendPhoto', [
                'chat_id' => $chatId, 
                'photo'   => "https://openweathermap.org/img/wn/{$icon}@2x.png", 
                'caption'      => $text, 
                'reply_markup' => weatherMenu(), 
            ]);
            return;
        } catch (RuntimeException $e) { 
            // Якщо зображення недоступне, надсилаємо текст.
        }
    }
    
    
    sendMessage($chatId, $text, weatherMenu());
}

function getWeatherTip($weather) 
{
    $temp      = $weather['main']['temp']; 
    $condition = $weather['weather'][0]['main'] ?? '';
    
    if ($condition === 'Thunderstorm') {
        return 'За грози краще відкласти прогулянку.';
    }
    
    if ($condition === 'Rain' || $condition === 'Drizzle') {
        return 'Не забудь парасольку!';
    }
    
    if ($condition === 'Snow' || $temp < 0) {
        return 'Не забудь теплу куртку та рукавички!';
    }
    
    if ($temp < 10) {
        return 'Варто взяти теплу куртку.';
    }
    
    if ($temp >= 25) {
        return 'Не забудь взяти воду на прогулянку.';
    }
    
    return 'Приємної прогулянки!';
}
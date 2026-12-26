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

if (! hash_equals(WEBHOOK_SECRET, $secret)) {
    http_response_code(403);
    exit;
}

// Отримуємо та декодуємо JSON
$json   = file_get_contents('php://input'); 
$update = json_decode($json, true);

if (! is_array($update)) {
    http_response_code(400);
    exit;
}

$message = $update['message'] ?? null; 

// Працюємо тільки з повідомленнями в особистому чаті
if (! $message || 
    ($message['chat']['type'] ?? '') !== 'private') {
    exit('OK');
}

$chatId = $message['chat']['id']; 
$text   = $message['text'] ?? '';

try {
    
    if (isset(
        $message['location']['latitude'], 
        $message['location']['longitude']
    )) {
        $lat = $message['location']['latitude']; 
        $lon = $message['location']['longitude']; 
        
        sendWeather(
            $chatId, 
            $lat, 
            $lon, 
            'За надісланою геолокацією'
        );
        
        exit('OK');
    }
    
    // Нормалізуємо текст, щоб працювали також введені вручну слова
    $command = mb_strtolower(trim($text), 'UTF-8'); 
    $command = rtrim($command, "!? .");
    
    switch ($command) {
        case '/start':
        case '← головне меню':
        case 'головне меню':
            sendMessage(
                $chatId, 
                "Привіт! Я WeatherBot.\nОбери потрібну дію.", 
                mainMenu()
            );
            break; 
        
        // case '🌤 погода':
        // case 'погода':
        // case 'яка погода':
        //     sendMessage(
        //         $chatId, 
        //         'Обери місто.', 
        //         weatherMenu()
        //     );
        //     break;
        
        case '🌤 погода':
        case 'погода':
        case 'яка погода':
            sendMessage(
                $chatId, 
                "Обери місто або надішли геолокацію.\n"
                . "Приблизні координати передаються OpenWeather. "
                . "Надсилати власну геолокацію необов'язково.", 
                weatherMenu()
            );
            break;
        
        
        case '💬 як справи':
            sendMessage(
                $chatId, 
                getAnswer('як справи'), 
                mainMenu()
            );
            break;
        
        case '🤖 хто ти':
            sendMessage(
                $chatId, 
                getAnswer('хто ти'), 
                mainMenu()
            );
            break;
        
        case '/help':
        case 'ℹ️ допомога':
        case 'допомога':
            sendMessage(
                $chatId, 
                'Напиши запитання або скористайся кнопками меню.', 
                mainMenu()
            );
            break; 
        
        // case 'київ':
        // case 'харків':
        // case 'львів':
        // case 'одеса':
        //     sendMessage(
        //         $chatId,
        //         'Обрано місто: ' . mb_convert_case(
        //             $command, MB_CASE_TITLE, 'UTF-8'
        //         ) . ".\nАктуальну погоду додамо в наступній роботі.",
        //         weatherMenu()
        //     );
        //     break;
        
        case 'київ':
        case 'харків':
        case 'львів':
        case 'одеса':
            $cities = [
                'київ'   => ['Київ', 50.45, 30.52], 
                'харків' => ['Харків', 49.99, 36.23], 
                'львів'  => ['Львів', 49.84, 24.03], 
                'одеса'  => ['Одеса', 46.48, 30.73], 
            ]; 
            
            $city = $cities[$command]; 
            
            sendWeather(
                $chatId, 
                $city[1], 
                $city[2], 
                $city[0]
            );
            break;
        
        
        default: 
            sendMessage($chatId, getAnswer($text));
    }

} catch (Throwable $e) {
    error_log('Помилка обробки повідомлення'); 
    http_response_code(500);
    exit;
}

echo 'OK';
<?php
// check-sms.php - Check for SMS (NO API KEY NEEDED)

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

error_reporting(E_ALL);
ini_set('display_errors', 1);

$orderId = $_GET['orderId'] ?? '';

if (!$orderId) {
    echo json_encode(['code' => null]);
    exit;
}

$orders = [];
if (file_exists('orders.json')) {
    $orders = json_decode(file_get_contents('orders.json'), true) ?? [];
}

if (!isset($orders[$orderId])) {
    echo json_encode(['code' => null]);
    exit;
}

$phone = $orders[$orderId]['phone'];

// Function to get SMS - NO API KEY NEEDED
function getSmsCode($phone) {
    // Try multiple free APIs
    
    // API 1: freesms.cc (works, no key)
    $url = "https://freesms.cc/api/messages/{$phone}";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data['messages'][0]['text'])) {
            // Extract 4-8 digit code
            preg_match('/\b\d{4,8}\b/', $data['messages'][0]['text'], $matches);
            if (!empty($matches)) {
                return $matches[0];
            }
        }
    }
    
    // API 2: receivesms.me (works, no key)
    $url = "https://receivesms.me/api/get-messages/{$phone}";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data['messages'][0]['text'])) {
            preg_match('/\b\d{4,8}\b/', $data['messages'][0]['text'], $matches);
            if (!empty($matches)) {
                return $matches[0];
            }
        }
    }
    
    // API 3: sms-online.co (works, no key)
    $url = "https://sms-online.co/api/get-sms/{$phone}";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data['sms'])) {
            preg_match('/\b\d{4,8}\b/', $data['sms'], $matches);
            if (!empty($matches)) {
                return $matches[0];
            }
        }
    }
    
    return null;
}

$code = getSmsCode($phone);

if ($code) {
    $orders[$orderId]['code'] = $code;
    $orders[$orderId]['status'] = 'completed';
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
}

echo json_encode(['code' => $code]);
?>
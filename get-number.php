<?php
// get-number.php - Get free number (NO API KEY NEEDED)

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

error_reporting(E_ALL);
ini_set('display_errors', 1);

$data = json_decode(file_get_contents('php://input'), true);
$service = $data['service'] ?? 'facebook';
$email = $data['email'] ?? '';
$reference = $data['reference'] ?? '';

// Function to get free number - NO API KEY NEEDED
function getFreeNumber() {
    // Try multiple free APIs
    
    // API 1: freesms.cc (works, no key)
    $url = "https://freesms.cc/api/numbers?country=US";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data[0]['phone'])) {
            return $data[0]['phone'];
        }
    }
    
    // API 2: receivesms.me (works, no key)
    $url = "https://receivesms.me/api/get-number?country=US";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data['number'])) {
            return $data['number'];
        }
    }
    
    // API 3: sms-online.co (works, no key)
    $url = "https://sms-online.co/api/get-number?country=US";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data['number'])) {
            return $data['number'];
        }
    }
    
    return null;
}

$phone = getFreeNumber();

if ($phone) {
    $orderId = 'SMS_' . date('Ymd_His') . '_' . uniqid();
    
    $orders = [];
    if (file_exists('orders.json')) {
        $orders = json_decode(file_get_contents('orders.json'), true) ?? [];
    }
    
    $orders[$orderId] = [
        'phone' => $phone,
        'service' => $service,
        'email' => $email,
        'reference' => $reference,
        'created' => time(),
        'code' => null,
        'status' => 'pending'
    ];
    
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    
    echo json_encode([
        'success' => true,
        'phone' => $phone,
        'orderId' => $orderId
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No numbers available. Please try again later.'
    ]);
}
?>
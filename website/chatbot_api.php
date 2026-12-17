<?php
// AgroMart chatbot bridge: reads the logged-in user from the PHP session
// and forwards the message to the Python chatbot service.
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/chatbot_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$message = is_array($input) ? trim((string)($input['message'] ?? '')) : '';

if ($message === '' || mb_strlen($message) > 500) {
    http_response_code(400);
    echo json_encode(['error' => 'Please send a message of up to 500 characters.']);
    exit();
}

// The user id comes ONLY from the server-side session, never from the browser.
$user_id = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
session_write_close();

$payload = json_encode(['message' => $message, 'user_id' => $user_id]);

$ch = curl_init(CHATBOT_API_URL . '/chat');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-Bridge-Secret: ' . CHATBOT_BRIDGE_SECRET,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $status !== 200) {
    http_response_code(502);
    echo json_encode(['error' => 'The assistant is unavailable right now. Please try again later.']);
    exit();
}

echo $response;

<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

$count_sql = "SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE user_id = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$result = $count_stmt->get_result();
$count = $result->fetch_assoc()['count'];

echo json_encode(['count' => (int)$count]);
?>
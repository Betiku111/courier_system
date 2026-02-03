<?php
require_once 'db_connect.php';

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, u.name as sender_name 
    FROM parcels p 
    JOIN users u ON p.sender_id = u.id 
    ORDER BY p.created_at DESC
");
$stmt->execute();
$parcels = $stmt->fetchAll();

echo json_encode(['status' => 'success', 'parcels' => $parcels]);
?>
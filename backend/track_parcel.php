<?php
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['tracking_no'])) {
    $tracking_no = $_GET['tracking_no'];

    $stmt = $pdo->prepare("
        SELECT p.*, u.name as sender_name, u.email as sender_email, u.phone as sender_phone
        FROM parcels p
        JOIN users u ON p.sender_id = u.id
        WHERE p.tracking_no = ?
    ");
    $stmt->execute([$tracking_no]);
    $parcel = $stmt->fetch();

    if ($parcel) {
        $stmt2 = $pdo->prepare("SELECT * FROM status_history WHERE parcel_id = ? ORDER BY updated_at DESC");
        $stmt2->execute([$parcel['id']]);
        $history = $stmt2->fetchAll();
        echo json_encode(['status' => 'success', 'parcel' => $parcel, 'history' => $history]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Parcel not found']);
    }
}
?>
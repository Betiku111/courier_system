<?php
require_once 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_name = $_POST['receiver_name'];
    $receiver_email = $_POST['receiver_email'];
    $receiver_phone = $_POST['receiver_phone'];
    $pickup_address = $_POST['pickup_address'];
    $delivery_address = $_POST['delivery_address'];
    $description = $_POST['description'];
    $weight = $_POST['weight'];
    $tracking_no = 'TRK' . uniqid();

    $stmt = $pdo->prepare("INSERT INTO parcels (tracking_no, sender_id, receiver_name, receiver_email, receiver_phone, pickup_address, delivery_address, description, weight) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$tracking_no, $sender_id, $receiver_name, $receiver_email, $receiver_phone, $pickup_address, $delivery_address, $description, $weight])) {
        // Insert into status_history
        $parcel_id = $pdo->lastInsertId();
        $status = 'booked';
        $stmt2 = $pdo->prepare("INSERT INTO status_history (parcel_id, status) VALUES (?, ?)");
        $stmt2->execute([$parcel_id, $status]);
        
        echo json_encode(['status' => 'success', 'tracking_no' => $tracking_no]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Booking failed']);
    }
}
?>
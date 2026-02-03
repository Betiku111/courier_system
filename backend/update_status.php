<?php
require_once 'db_connect.php';
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parcel_id = $_POST['parcel_id'];
    $new_status = $_POST['status'];

    // Update parcel status
    $stmt = $pdo->prepare("UPDATE parcels SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $parcel_id])) {
        // Insert into status_history
        $stmt2 = $pdo->prepare("INSERT INTO status_history (parcel_id, status) VALUES (?, ?)");
        $stmt2->execute([$parcel_id, $new_status]);

        // Fetch sender and receiver emails
        $stmt3 = $pdo->prepare("
            SELECT u.email as sender_email, p.receiver_email, p.tracking_no, u.name as sender_name, p.receiver_name
            FROM parcels p
            JOIN users u ON p.sender_id = u.id
            WHERE p.id = ?
        ");
        $stmt3->execute([$parcel_id]);
        $parcel_info = $stmt3->fetch();

        // Send notifications
        $subject = "Parcel Status Update: " . ucwords(str_replace('_', ' ', $new_status));
        $message = "
            <h2>Parcel Status Update</h2>
            <p>Your parcel with tracking number <strong>{$parcel_info['tracking_no']}</strong> 
            has been updated to <strong>{$new_status}</strong>.</p>
            <p><strong>Sender:</strong> {$parcel_info['sender_name']}</p>
            <p><strong>Receiver:</strong> {$parcel_info['receiver_name']}</p>
            <br>
            <p>Thank you for using our courier service!</p>
        ";

        // Send to sender
        $sender_sent = sendEmail($parcel_info['sender_email'], $subject, $message);
        
        // Send to receiver
        $receiver_sent = sendEmail($parcel_info['receiver_email'], $subject, $message);

        if ($sender_sent && $receiver_sent) {
            echo json_encode(['status' => 'success', 'message' => 'Status updated and notifications sent']);
        } else {
            echo json_encode(['status' => 'partial', 'message' => 'Status updated but some notifications failed']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Status update failed']);
    }
}

function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your_email@gmail.com'; // Replace with your email
        $mail->Password   = 'your_app_password';    // Replace with your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('your_email@gmail.com', 'Courier System');
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // Plain text version
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>
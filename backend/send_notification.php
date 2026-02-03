<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

// Database connection
require_once 'db_connect.php';

// Function to send email notification
function sendEmailNotification($to, $subject, $body, $isHTML = true) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Set your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your_email@gmail.com'; // Your email address
        $mail->Password   = 'your_app_password'; // Your app password (not your regular password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('your_email@gmail.com', 'Courier System');
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        
        if (!$isHTML) {
            $mail->AltBody = strip_tags($body);
        }
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Handle notification requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the raw POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action'])) {
        switch ($input['action']) {
            case 'status_update':
                if (isset($input['parcel_id']) && isset($input['new_status'])) {
                    $parcel_id = $input['parcel_id'];
                    $new_status = $input['new_status'];
                    
                    // Get parcel details
                    $stmt = $pdo->prepare("
                        SELECT p.*, u.email as sender_email, u.name as sender_name 
                        FROM parcels p 
                        JOIN users u ON p.sender_id = u.id 
                        WHERE p.id = ?
                    ");
                    $stmt->execute([$parcel_id]);
                    $parcel = $stmt->fetch();
                    
                    if ($parcel) {
                        // Prepare notification content
                        $subject = "Parcel Status Update: " . ucwords(str_replace('_', ' ', $new_status));
                        $body = "
                            <h2>Parcel Status Update</h2>
                            <p>Your parcel with tracking number <strong>{$parcel['tracking_no']}</strong> 
                            has been updated to <strong>{$new_status}</strong>.</p>
                            <p><strong>Sender:</strong> {$parcel['sender_name']}</p>
                            <p><strong>Receiver:</strong> {$parcel['receiver_name']}</p>
                            <p><strong>Delivery Address:</strong> {$parcel['delivery_address']}</p>
                            <br>
                            <p>Thank you for using our courier service!</p>
                        ";
                        
                        // Send to sender
                        $sender_sent = sendEmailNotification($parcel['sender_email'], $subject, $body);
                        
                        // Send to receiver
                        $receiver_sent = sendEmailNotification($parcel['receiver_email'], $subject, $body);
                        
                        if ($sender_sent && $receiver_sent) {
                            echo json_encode([
                                'status' => 'success', 
                                'message' => 'Notifications sent to both sender and receiver'
                            ]);
                        } else {
                            echo json_encode([
                                'status' => 'partial', 
                                'message' => 'Notifications partially sent'
                            ]);
                        }
                    } else {
                        echo json_encode([
                            'status' => 'error', 
                            'message' => 'Parcel not found'
                        ]);
                    }
                }
                break;
                
            case 'booking_confirmation':
                if (isset($input['tracking_no']) && isset($input['sender_email']) && isset($input['receiver_email'])) {
                    $tracking_no = $input['tracking_no'];
                    $sender_email = $input['sender_email'];
                    $receiver_email = $input['receiver_email'];
                    
                    $subject = "Parcel Booking Confirmation";
                    $body = "
                        <h2>Parcel Booking Confirmed</h2>
                        <p>Your parcel has been successfully booked with tracking number: 
                        <strong>{$tracking_no}</strong>.</p>
                        <p>You will receive notifications at every stage of the delivery process.</p>
                        <br>
                        <p>Thank you for using our courier service!</p>
                    ";
                    
                    // Send to sender
                    $sender_sent = sendEmailNotification($sender_email, $subject, $body);
                    
                    // Send to receiver
                    $receiver_sent = sendEmailNotification($receiver_email, $subject, $body);
                    
                    if ($sender_sent && $receiver_sent) {
                        echo json_encode([
                            'status' => 'success', 
                            'message' => 'Booking confirmations sent to both sender and receiver'
                        ]);
                    } else {
                        echo json_encode([
                            'status' => 'partial', 
                            'message' => 'Booking confirmations partially sent'
                        ]);
                    }
                }
                break;
                
            default:
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Invalid action'
                ]);
        }
    } else {
        echo json_encode([
            'status' => 'error', 
            'message' => 'No action specified'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Invalid request method'
    ]);
}
?>
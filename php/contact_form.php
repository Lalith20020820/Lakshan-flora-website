<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}


$input = file_get_contents('php://input');
$data = json_decode($input, true);


if (!$data) {
    sendJSONResponse(false, 'No data received');
}


$name = isset($data['name']) ? sanitizeInput($data['name']) : '';
$email = isset($data['email']) ? sanitizeInput($data['email']) : '';
$phone = isset($data['phone']) ? sanitizeInput($data['phone']) : '';
$subject = isset($data['subject']) ? sanitizeInput($data['subject']) : '';
$message = isset($data['message']) ? sanitizeInput($data['message']) : '';
$newsletter = isset($data['newsletter']) ? (bool)$data['newsletter'] : false;


$errors = [];

if (strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters long';
}

if (!validateEmail($email)) {
    $errors[] = 'Invalid email address';
}

if (!validatePhone($phone)) {
    $errors[] = 'Invalid phone number';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
}

if (strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters long';
}

if (!empty($errors)) {
    sendJSONResponse(false, implode(', ', $errors));
}

$conn = getDBConnection();

if (!$conn) {
    sendJSONResponse(false, 'Database connection failed');
}

try {
    $stmt = $conn->prepare("
        INSERT INTO contact_messages 
        (name, email, phone, subject, message, newsletter, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }
    

    $stmt->bind_param("sssssi", $name, $email, $phone, $subject, $message, $newsletter);
    

    if ($stmt->execute()) {

        $emailSubject = "New Contact Form Submission - " . $subject;
        $emailMessage = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #2d5016; color: white; padding: 20px; text-align: center; }
                    .content { background-color: #f8f9fa; padding: 20px; }
                    .field { margin-bottom: 15px; }
                    .label { font-weight: bold; color: #2d5016; }
                    .value { color: #333; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>New Contact Form Submission</h2>
                    </div>
                    <div class='content'>
                        <div class='field'>
                            <span class='label'>Name:</span>
                            <span class='value'>{$name}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Email:</span>
                            <span class='value'>{$email}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Phone:</span>
                            <span class='value'>{$phone}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Subject:</span>
                            <span class='value'>{$subject}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Message:</span>
                            <div class='value'>" . nl2br($message) . "</div>
                        </div>
                        <div class='field'>
                            <span class='label'>Newsletter:</span>
                            <span class='value'>" . ($newsletter ? 'Yes' : 'No') . "</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Submitted:</span>
                            <span class='value'>" . date('Y-m-d H:i:s') . "</span>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        sendEmail(ADMIN_EMAIL, $emailSubject, $emailMessage);
        
        $customerEmailSubject = "Thank you for contacting Lakshan Flora";
        $customerEmailMessage = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #2d5016; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Thank You for Contacting Us!</h2>
                    </div>
                    <div class='content'>
                        <p>Dear {$name},</p>
                        <p>Thank you for getting in touch with Lakshan Flora. We have received your message and will respond to your inquiry as soon as possible.</p>
                        <p>Your message details:</p>
                        <p><strong>Subject:</strong> {$subject}</p>
                        <p><strong>Message:</strong><br>" . nl2br($message) . "</p>
                        <p>If you have any urgent questions, please feel free to call us at +94 77 123 4567.</p>
                        <p>Best regards,<br>
                        <strong>Lakshan Flora Team</strong></p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        sendEmail($email, $customerEmailSubject, $customerEmailMessage);
        
        if ($newsletter) {
            $stmt2 = $conn->prepare("
                INSERT INTO newsletter_subscribers (email, name, subscribed_at) 
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE name = ?, updated_at = NOW()
            ");
            $stmt2->bind_param("sss", $email, $name, $name);
            $stmt2->execute();
            $stmt2->close();
        }
        
        sendJSONResponse(true, 'Message sent successfully!', ['id' => $stmt->insert_id]);
    } else {
        throw new Exception('Failed to insert data: ' . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log('Contact form error: ' . $e->getMessage());
    sendJSONResponse(false, 'An error occurred while processing your request');
} finally {
    if ($conn) {
        $conn->close();
    }
}

?>
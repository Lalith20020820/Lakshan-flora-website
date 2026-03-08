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
$service = isset($data['service']) ? sanitizeInput($data['service']) : '';
$rating = isset($data['rating']) ? (int)$data['rating'] : 0;
$review = isset($data['review']) ? sanitizeInput($data['review']) : '';

$errors = [];

if (strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters long';
}

if (!validateEmail($email)) {
    $errors[] = 'Invalid email address';
}

if (empty($service)) {
    $errors[] = 'Please select a service';
}

if ($rating < 1 || $rating > 5) {
    $errors[] = 'Please select a rating between 1 and 5';
}

if (strlen($review) < 20) {
    $errors[] = 'Review must be at least 20 characters long';
}

if (strlen($review) > 1000) {
    $errors[] = 'Review must not exceed 1000 characters';
}

if (!empty($errors)) {
    sendJSONResponse(false, implode(', ', $errors));
}

$conn = getDBConnection();

if (!$conn) {
    sendJSONResponse(false, 'Database connection failed');
}

try {
    $checkStmt = $conn->prepare("
        SELECT id FROM testimonials 
        WHERE email = ? 
        AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    
    if (!$checkStmt) {
        throw new Exception('Failed to prepare check statement: ' . $conn->error);
    }
    
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $checkStmt->close();
        sendJSONResponse(false, 'You have already submitted a review recently. Please try again after 30 days.');
    }
    
    $checkStmt->close();
    
    $stmt = $conn->prepare("
        INSERT INTO testimonials 
        (name, email, service, rating, review, status, created_at) 
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }
    
    $stmt->bind_param("sssis", $name, $email, $service, $rating, $review);
    
    if ($stmt->execute()) {
        $testimonialId = $stmt->insert_id;
        
        $emailSubject = "New Testimonial Submitted - Rating: " . $rating . " Stars";
        $stars = str_repeat('⭐', $rating);
        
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
                    .rating { font-size: 24px; color: #ffc107; }
                    .review-box { background-color: white; padding: 15px; border-left: 4px solid #2d5016; margin: 15px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>New Customer Testimonial</h2>
                    </div>
                    <div class='content'>
                        <div class='field'>
                            <span class='label'>Customer Name:</span>
                            <span class='value'>{$name}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Email:</span>
                            <span class='value'>{$email}</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Service Used:</span>
                            <span class='value'>" . ucfirst($service) . "</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Rating:</span>
                            <div class='rating'>{$stars} ({$rating}/5)</div>
                        </div>
                        <div class='field'>
                            <span class='label'>Review:</span>
                            <div class='review-box'>" . nl2br($review) . "</div>
                        </div>
                        <div class='field'>
                            <span class='label'>Submitted:</span>
                            <span class='value'>" . date('Y-m-d H:i:s') . "</span>
                        </div>
                        <div class='field'>
                            <span class='label'>Status:</span>
                            <span class='value' style='color: orange;'>Pending Approval</span>
                        </div>
                        <div style='margin-top: 20px; padding: 15px; background-color: #fff3cd; border-radius: 5px;'>
                            <p><strong>Action Required:</strong> Please review this testimonial and approve/reject it from the admin panel.</p>
                            <p>Testimonial ID: {$testimonialId}</p>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        sendEmail(ADMIN_EMAIL, $emailSubject, $emailMessage);
        
        $customerEmailSubject = "Thank you for your review - Lakshan Flora";
        $customerEmailMessage = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #2d5016; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; }
                    .rating { font-size: 24px; color: #ffc107; text-align: center; margin: 20px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Thank You for Your Review!</h2>
                    </div>
                    <div class='content'>
                        <p>Dear {$name},</p>
                        <p>Thank you for taking the time to share your experience with Lakshan Flora. Your feedback is incredibly valuable to us and helps us continue to improve our services.</p>
                        
                        <div class='rating'>{$stars}</div>
                        
                        <p><strong>Your Review:</strong></p>
                        <div style='background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                            " . nl2br($review) . "
                        </div>
                        
                        <p>Your testimonial is currently under review and will be published on our website shortly after approval.</p>
                        
                        <p>We truly appreciate your business and look forward to serving you again in the future!</p>
                        
                        <p>Best regards,<br>
                        <strong>Lakshan Flora Team</strong></p>
                        
                        <p style='font-size: 0.9rem; color: #666; margin-top: 20px;'>
                            If you have any questions, feel free to contact us at +94 77 123 4567 or info@lakshanflora.lk
                        </p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        sendEmail($email, $customerEmailSubject, $customerEmailMessage);
        
        sendJSONResponse(true, 'Thank you for your review! Your testimonial has been submitted and will be published after approval.', [
            'id' => $testimonialId,
            'status' => 'pending'
        ]);
    } else {
        throw new Exception('Failed to insert testimonial: ' . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log('Testimonial submission error: ' . $e->getMessage());
    sendJSONResponse(false, 'An error occurred while processing your testimonial. Please try again later.');
} finally {
    if ($conn) {
        $conn->close();
    }
}

?>
<?php
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    require_once 'config.php';
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $featured = isset($_GET['featured']) ? (bool)$_GET['featured'] : false;
    
    $conn = getDBConnection();
    
    if (!$conn) {
        sendJSONResponse(false, 'Database connection failed');
    }
    
    try {
        $sql = "SELECT id, name, service, rating, review, created_at 
                FROM testimonials 
                WHERE status = 'approved'";
        
        if ($featured) {
            $sql .= " AND featured = 1";
        }
        
        $sql .= " ORDER BY featured DESC, created_at DESC LIMIT ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $testimonials = [];
        while ($row = $result->fetch_assoc()) {
            $testimonials[] = $row;
        }
        
        sendJSONResponse(true, 'Testimonials retrieved successfully', $testimonials);
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        error_log('Get testimonials error: ' . $e->getMessage());
        sendJSONResponse(false, 'Failed to retrieve testimonials');
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'stats') {
    require_once 'config.php';
    
    $conn = getDBConnection();
    
    if (!$conn) {
        sendJSONResponse(false, 'Database connection failed');
    }
    
    try {
        $sql = "SELECT 
                COUNT(*) as total,
                AVG(rating) as average_rating,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
                FROM testimonials";
        
        $result = $conn->query($sql);
        $stats = $result->fetch_assoc();
        
        sendJSONResponse(true, 'Statistics retrieved successfully', $stats);
        
        $conn->close();
        
    } catch (Exception $e) {
        error_log('Get testimonial stats error: ' . $e->getMessage());
        sendJSONResponse(false, 'Failed to retrieve statistics');
    }
}
?>
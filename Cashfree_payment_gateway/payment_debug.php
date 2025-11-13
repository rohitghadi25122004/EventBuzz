<?php
// Simple debugging utility for Cashfree integration
// Place this at the beginning of each payment-related file

// Start session to access session data
session_start();

// Set appropriate content type
header('Content-Type: text/plain');

echo "===== PAYMENT GATEWAY DEBUG INFO =====\n\n";

// Check session
echo "SESSION DATA:\n";
echo "User logged in: " . (isset($_SESSION['user_id']) ? "Yes (ID: {$_SESSION['user_id']})" : "No") . "\n";
echo "Session active: " . (session_status() === PHP_SESSION_ACTIVE ? "Yes" : "No") . "\n\n";

// Check if we have payment data
echo "PAYMENT DATA IN SESSION:\n";
if (isset($_SESSION['payment_data'])) {
    print_r($_SESSION['payment_data']);
} else {
    echo "No payment data in session\n";
}

echo "\n";

// Check database connection
echo "DATABASE CONNECTION:\n";
try {
    require 'db.php';
    echo "Database connection successful\n";
    
    // Check if user exists
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "User found: " . $user['full_name'] . " (" . $user['email'] . ")\n";
        } else {
            echo "User not found in database despite having session ID\n";
        }
    }
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
}

echo "\n";

// Check file paths
echo "FILE PATHS:\n";
echo "Current script: " . __FILE__ . "\n";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "Script filename: " . $_SERVER['SCRIPT_FILENAME'] . "\n";
echo "Script name: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "PHP self: " . $_SERVER['PHP_SELF'] . "\n";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "\n\n";

// Check server environment
echo "SERVER ENVIRONMENT:\n";
echo "Server software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
echo "Server name: " . $_SERVER['SERVER_NAME'] . "\n";
echo "Server port: " . $_SERVER['SERVER_PORT'] . "\n";
echo "PHP version: " . phpversion() . "\n\n";

// Debug info
echo "===== END DEBUG INFO =====\n";
?> 
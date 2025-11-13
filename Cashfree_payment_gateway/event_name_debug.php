<?php
// Start session
session_start();

// Set content type to text
header('Content-Type: text/plain');

echo "=== EVENT NAME DEBUGGING ===\n\n";

// Display session data
echo "SESSION DATA:\n";
echo "current_event_name: " . ($_SESSION['current_event_name'] ?? "not set") . "\n";
echo "current_payment['event_name']: " . ($_SESSION['current_payment']['event_name'] ?? "not set") . "\n";
echo "pending_event['event_name']: " . ($_SESSION['pending_event']['event_name'] ?? "not set") . "\n";
echo "user_id: " . ($_SESSION['user_id'] ?? "not logged in") . "\n\n";

// Show all session data
echo "FULL SESSION DATA:\n";
print_r($_SESSION);
echo "\n\n";

// Check database for events
echo "DATABASE EVENT CHECK:\n";
try {
    require '../db.php';
    
    // Check if any events exist
    $stmt = $conn->query("SELECT COUNT(*) as count FROM events");
    $eventCount = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total events in database: " . $eventCount['count'] . "\n";
    
    // List some events
    $stmt = $conn->query("SELECT event_id, name FROM events LIMIT 5");
    echo "First few events:\n";
    while ($event = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- ID: " . $event['event_id'] . ", Name: " . $event['name'] . "\n";
    }
    
    // If user is logged in, check their bookings
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT booking_id, event_name, booking_date FROM bookings WHERE user_id = :user_id ORDER BY booking_date DESC");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        echo "\nUser bookings:\n";
        $hasBookings = false;
        while ($booking = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- Booking ID: " . $booking['booking_id'] . ", Event: " . $booking['event_name'] . ", Date: " . $booking['booking_date'] . "\n";
            $hasBookings = true;
        }
        
        if (!$hasBookings) {
            echo "No bookings found for this user.\n";
        }
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}

echo "\n";

// Show request data
echo "REQUEST DATA:\n";
echo "GET Parameters:\n";
print_r($_GET);
echo "\nPOST Parameters:\n";
print_r($_POST);

echo "\n\n";

// Force set event name in session if available in query
if (isset($_GET['force_event'])) {
    $eventName = $_GET['force_event'];
    $_SESSION['current_event_name'] = $eventName;
    $_SESSION['current_payment']['event_name'] = $eventName;
    echo "FORCED EVENT NAME SET TO: " . $eventName . "\n";
    echo "Refresh the payment page for changes to take effect.\n";
}

echo "\n=== END OF DEBUGGING ===\n";
?> 
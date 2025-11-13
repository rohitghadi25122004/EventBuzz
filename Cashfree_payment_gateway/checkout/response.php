<?php
$secretkey = getenv('CASHFREE_SECRET_KEY');

if (empty($secretkey)) {
    error_log("[EVENT ERROR] Cashfree secret key is not configured");
    http_response_code(500);
    die("Cashfree payment gateway is not configured correctly.");
}

// Direct session initialization
session_start();

// Debug payment data 
error_log("[EVENT DEBUG] Starting response.php processing");
error_log("[EVENT DEBUG] SESSION data: " . print_r($_SESSION, true));
error_log("[EVENT DEBUG] POST data: " . print_r($_POST, true));

// Include database connection
require '../../db.php';

// Validate input
$orderId = isset($_POST["orderId"]) ? $_POST["orderId"] : "";
$EventName = isset($_POST["EventName"]) ? $_POST["EventName"] : "";
$orderAmount = isset($_POST["orderAmount"]) ? $_POST["orderAmount"] : "";
$referenceId = isset($_POST["referenceId"]) ? $_POST["referenceId"] : "";
$txStatus = isset($_POST["txStatus"]) ? $_POST["txStatus"] : "";
$paymentMode = isset($_POST["paymentMode"]) ? $_POST["paymentMode"] : "";
$txMsg = isset($_POST["txMsg"]) ? $_POST["txMsg"] : "";
$txTime = isset($_POST["txTime"]) ? $_POST["txTime"] : "";
$signature = isset($_POST["signature"]) ? $_POST["signature"] : "";

error_log("[EVENT DEBUG] Initial EventName value: " . ($EventName ? $EventName : "EMPTY"));

// Try direct access to order ID in frmbook_event.php
// Check if we can look up the event name from bookings using the order ID
if (empty($EventName) && !empty($orderId)) {
    try {
        $stmt = $conn->prepare("SELECT e.name FROM bookings b JOIN events e ON b.event_name = e.name WHERE b.booking_id = :order_id");
        $orderIdNumeric = preg_replace('/[^0-9]/', '', $orderId); // Extract numeric part
        $stmt->bindParam(':order_id', $orderIdNumeric);
        $stmt->execute();
        $eventResult = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($eventResult && isset($eventResult['name'])) {
            $EventName = $eventResult['name'];
            error_log("[EVENT DEBUG] Retrieved event name from order ID lookup: " . $EventName);
        } else {
            error_log("[EVENT DEBUG] No event found with order ID: " . $orderId);
        }
    } catch (PDOException $e) {
        error_log("[EVENT DEBUG] Database error looking up order ID: " . $e->getMessage());
    }
}

// IMPORTANT: Cashfree payment gateway doesn't return the custom EventName parameter
// We need to retrieve it from our session data or try to get it from bookings table
if (empty($EventName)) {
    error_log("[EVENT DEBUG] EventName is still empty after order ID lookup");
    
    // First try from session variables
    if (isset($_SESSION['current_event_name']) && !empty($_SESSION['current_event_name'])) {
        $EventName = $_SESSION['current_event_name'];
        error_log("[EVENT DEBUG] Retrieved event name from session: " . $EventName);
    } 
    // Then try from the current_payment session data
    else if (isset($_SESSION['current_payment']['event_name']) && !empty($_SESSION['current_payment']['event_name'])) {
        $EventName = $_SESSION['current_payment']['event_name'];
        error_log("[EVENT DEBUG] Retrieved event name from current_payment session: " . $EventName);
    }
    // If still empty and we have user ID, try to get from most recent booking
    else if (isset($_SESSION['user_id'])) {
        error_log("[EVENT DEBUG] Trying to get event name from recent booking for user ID: " . $_SESSION['user_id']);
        try {
            $stmt = $conn->prepare("SELECT event_name FROM bookings WHERE user_id = :user_id ORDER BY booking_date DESC LIMIT 1");
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && isset($result['event_name'])) {
                $EventName = $result['event_name'];
                error_log("[EVENT DEBUG] Retrieved event name from recent booking: " . $EventName);
            } else {
                error_log("[EVENT DEBUG] No recent bookings found for user ID: " . $_SESSION['user_id']);
                
                // Fallback: Get ANY event from the database as a last resort
                $stmtAny = $conn->query("SELECT name FROM events LIMIT 1");
                $anyEvent = $stmtAny->fetch(PDO::FETCH_ASSOC);
                if ($anyEvent) {
                    $EventName = $anyEvent['name'];
                    error_log("[EVENT DEBUG] Fallback to any event from database: " . $EventName);
                } else {
                    error_log("[EVENT DEBUG] No events found in database at all!");
                    
                    // LAST RESORT: Hardcoded event name
                    $fallbackEvents = ['Pubg', 'Room Battle', 'Marathon'];
                    $EventName = $fallbackEvents[0]; // Use the first one
                    error_log("[EVENT DEBUG] Using hardcoded event name: " . $EventName);
                }
            }
        } catch (PDOException $e) {
            error_log("[EVENT DEBUG] Database error getting event name: " . $e->getMessage());
            
            // LAST RESORT: Hardcoded event name after database error
            $fallbackEvents = ['Pubg', 'Room Battle', 'Marathon'];
            $EventName = $fallbackEvents[0]; // Use the first one
            error_log("[EVENT DEBUG] Using hardcoded event name after DB error: " . $EventName);
        }
    } else {
        error_log("[EVENT DEBUG] No user_id in session to look up bookings");
        
        // LAST RESORT: Hardcoded event name with no user ID
        $fallbackEvents = ['Pubg', 'Room Battle', 'Marathon'];
        $EventName = $fallbackEvents[0]; // Use the first one
        error_log("[EVENT DEBUG] Using hardcoded event name without user ID: " . $EventName);
    }
}

error_log("[EVENT DEBUG] Final EventName value: " . ($EventName ? $EventName : "STILL EMPTY"));

// Store all POST data in session for debugging
$_SESSION['last_payment_response'] = $_POST;

// In case we found an event name, store it in session for use in future requests
if (!empty($EventName)) {
    $_SESSION['current_event_name'] = $EventName;
}

// Correct signature calculation (without EventName)
$data = $orderId.$orderAmount.$referenceId.$txStatus.$paymentMode.$txMsg.$txTime;

// Generate HMAC SHA256 hash
$hash_hmac = hash_hmac('sha256', $data, $secretkey, true);
$computedSignature = base64_encode($hash_hmac);

// Get user details
$user_id = $_SESSION['user_id'] ?? null;
$username = '';
$userEmail = '';

if ($user_id) {
    try {
        $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userData) {
            $username = $userData['full_name'];
            $userEmail = $userData['email'];
        }
    } catch (PDOException $e) {
        // Handle error silently
    }
}

// Update booking record with payment details if payment is successful
if ($txStatus === 'SUCCESS' && $user_id && !empty($EventName)) {
    try {
        $updateStmt = $conn->prepare("UPDATE bookings SET 
            payment_status = :payment_status,
            payment_id = :payment_id,
            payment_mode = :payment_mode,
            payment_time = :payment_time
            WHERE user_id = :user_id AND event_name = :event_name");
            
        $updateStmt->bindParam(':payment_status', $txStatus);
        $updateStmt->bindParam(':payment_id', $referenceId);
        $updateStmt->bindParam(':payment_mode', $paymentMode);
        $updateStmt->bindParam(':payment_time', $txTime);
        $updateStmt->bindParam(':user_id', $user_id);
        $updateStmt->bindParam(':event_name', $EventName);
        $updateStmt->execute();
    } catch (PDOException $e) {
        // Log error but continue
        error_log("Database error updating payment: " . $e->getMessage());
    }
}

// Get event details if available
$eventDetails = null;
if (!empty($EventName)) {
    try {
        $stmt = $conn->prepare("SELECT * FROM events WHERE name = :event_name");
        $stmt->bindParam(':event_name', $EventName);
        $stmt->execute();
        $eventDetails = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }
}

// Generate receipt content for download
$receiptContent = '';
if ($txStatus === 'SUCCESS') {
    $receiptContent = "
        PAYMENT RECEIPT
        ------------------------------
        Order ID: $orderId
        Reference ID: $referenceId
        Amount: ₹$orderAmount
        Event: $EventName
        Customer: $username
        Email: $userEmail
        Payment Method: $paymentMode
        Status: $txStatus
        Date/Time: $txTime
        ------------------------------
        Thank you for your payment!
        LocalBuzzz Events
    ";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Cashfree - Payment Response</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        .response-container {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin: 30px auto;
            max-width: 800px;
            position: relative;
        }
        .response-header {
            padding: 25px;
            text-align: center;
            background: linear-gradient(45deg, #6a11cb, #2575fc);
            color: white;
        }
        .response-header h2 {
            margin: 0;
            font-weight: 600;
        }
        .success-header {
            background: linear-gradient(45deg, #00b09b, #96c93d);
        }
        .failed-header {
            background: linear-gradient(45deg, #ff416c, #ff4b2b);
        }
        .response-body {
            padding: 30px;
        }
        .table {
            margin-bottom: 0;
        }
        .table td, .table th {
            padding: 15px;
            vertical-align: middle;
        }
        .table td:first-child {
            font-weight: 600;
            width: 40%;
        }
        .payment-status {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
        }
        .status-success {
            background-color: #d4edda;
            color: #155724;
        }
        .status-failed {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .action-buttons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(50, 50, 93, 0.11), 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        .btn-primary {
            background: linear-gradient(45deg, #6a11cb, #2575fc);
            border: none;
        }
        .btn-success {
            background: linear-gradient(45deg, #00b09b, #96c93d);
            border: none;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(50, 50, 93, 0.1), 0 3px 6px rgba(0, 0, 0, 0.08);
        }
        .btn i {
            margin-right: 8px;
        }
        .event-info, .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .info-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #6a11cb;
        }
        .event-name-highlight {
            font-size: 22px;
            color: #6a11cb;
            font-weight: 700;
            margin-bottom: 5px;
            text-align: center;
            padding: 10px;
            background: rgba(106, 17, 203, 0.1);
            border-radius: 10px;
            margin-top: -15px;
            margin-bottom: 20px;
        }
        @media print {
            .action-buttons, .btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="response-container">
            <?php if ($signature === $computedSignature): ?>
                <div class="response-header <?php echo $txStatus === 'SUCCESS' ? 'success-header' : 'failed-header'; ?>">
                    <h2>Payment <?php echo $txStatus === 'SUCCESS' ? 'Successful' : 'Failed'; ?></h2>
                    <p><?php echo $txStatus === 'SUCCESS' ? 'Your payment has been processed successfully' : 'There was an issue with your payment'; ?></p>
                </div>
                <div class="response-body">
                    <?php if (!empty($EventName)): ?>
                    <div class="event-name-highlight">
                        <i class="fas fa-calendar-check"></i> Event: <?php echo htmlspecialchars($EventName); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($username)): ?>
                    <div class="user-info">
                        <div class="info-title"><i class="fas fa-user"></i> Customer Information</div>
                        <div>Name: <?php echo htmlspecialchars($username); ?></div>
                        <div>Email: <?php echo htmlspecialchars($userEmail); ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($eventDetails): ?>
                    <div class="event-info">
                        <div class="info-title"><i class="fas fa-calendar-alt"></i> Event Information</div>
                        <div>Location: <?php echo htmlspecialchars($eventDetails['location']); ?></div>
                        <div>Date: <?php echo htmlspecialchars($eventDetails['start_date']); ?> to <?php echo htmlspecialchars($eventDetails['end_date']); ?></div>
                    </div>
                    <?php endif; ?>

                    <table class="table table-hover">
                        <tbody>
                            <tr>
                                <td>Order ID:</td>
                                <td><?php echo htmlspecialchars($orderId); ?></td>
                            </tr>
                            <tr>
                                <td>Amount:</td>
                                <td>₹<?php echo htmlspecialchars($orderAmount); ?></td>
                            </tr>
                            <tr>
                                <td>Reference ID:</td>
                                <td><?php echo htmlspecialchars($referenceId); ?></td>
                            </tr>
                            <tr>
                                <td>Status:</td>
                                <td>
                                    <span class="payment-status status-<?php echo strtolower($txStatus) === 'success' ? 'success' : (strtolower($txStatus) === 'failed' ? 'failed' : 'pending'); ?>">
                                        <?php echo htmlspecialchars($txStatus); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Payment Method:</td>
                                <td><?php echo htmlspecialchars($paymentMode); ?></td>
                            </tr>
                            <tr>
                                <td>Message:</td>
                                <td><?php echo htmlspecialchars($txMsg); ?></td>
                            </tr>
                            <tr>
                                <td>Transaction Time:</td>
                                <td><?php echo htmlspecialchars($txTime); ?></td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="action-buttons">
                        <?php if ($txStatus === 'SUCCESS'): ?>
                            <a href="../../generate_certificate.php?event_name=<?php echo urlencode($EventName); ?>&payment_status=<?php echo urlencode($txStatus); ?>&payment_id=<?php echo urlencode($referenceId); ?>&payment_mode=<?php echo urlencode($paymentMode); ?>&payment_time=<?php echo urlencode($txTime); ?>" 
                               class="btn btn-success">
                                <i class="fas fa-certificate"></i> View Certificate
                            </a>
                            
                            <a href="javascript:void(0);" onclick="downloadReceipt()" class="btn btn-primary">
                                <i class="fas fa-download"></i> Download Receipt
                            </a>
                            
                            <a href="../../index.php" class="btn btn-info">
                                <i class="fas fa-home"></i> Return to Home
                            </a>
                            
                            <?php if ($txStatus === 'SUCCESS' && !empty($EventName)): ?>
                            <div class="alert alert-info mt-3">
                                <strong>Auto-redirect in <span id="countdown">15</span> seconds.</strong> 
                                <button class="btn btn-sm btn-secondary ml-2" onclick="cancelRedirect()">Cancel</button>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="../../index.php" class="btn btn-primary">
                                <i class="fas fa-home"></i> Return to Home
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="response-header failed-header">
                    <h2>Verification Failed</h2>
                    <p>Signature verification has failed</p>
                </div>
                <div class="response-body">
                    <div class="alert alert-danger">
                        <strong>Error:</strong> We couldn't verify this payment transaction. Please contact support with your order ID.
                    </div>
                    
                    <table class="table table-hover">
                        <tbody>
                            <tr>
                                <td>Order ID:</td>
                                <td><?php echo htmlspecialchars($orderId); ?></td>
                            </tr>
                            <tr>
                                <td>Amount:</td>
                                <td>₹<?php echo htmlspecialchars($orderAmount); ?></td>
                            </tr>
                            <tr>
                                <td>Status:</td>
                                <td>
                                    <span class="payment-status status-failed">
                                        VERIFICATION FAILED
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="action-buttons">
                        <a href="../../index.php" class="btn btn-primary">
                            <i class="fas fa-home"></i> Return to Home
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Function to download the receipt as a text file
    function downloadReceipt() {
        const receiptContent = `<?php echo $receiptContent; ?>`;
        const element = document.createElement('a');
        element.setAttribute('href', 'data:text/plain;charset=utf-8,' + encodeURIComponent(receiptContent));
        element.setAttribute('download', 'Receipt-<?php echo $orderId; ?>.txt');
        element.style.display = 'none';
        document.body.appendChild(element);
        element.click();
        document.body.removeChild(element);
    }
    
    // Function to cancel the auto-redirect
    function cancelRedirect() {
        redirectCountdown = -1; // Set to negative to prevent redirect
        if (countdownEl) {
            var parent = countdownEl.parentElement;
            if (parent) parent.innerHTML = '<strong>Auto-redirect cancelled</strong>';
        }
    }
    
    <?php if ($txStatus === 'SUCCESS' && !empty($EventName)): ?>
    // Only redirect if we have a valid event name
    var redirectCountdown = 15; // Increased from 5 to 15 seconds
    var countdownEl = document.getElementById('countdown');
    
    function updateCountdown() {
        if (redirectCountdown > 0) {
            redirectCountdown--;
            if (countdownEl) countdownEl.innerText = redirectCountdown;
            setTimeout(updateCountdown, 1000);
        } else {
            window.location.href = "../../generate_certificate.php?event_name=<?php echo urlencode($EventName); ?>&payment_status=<?php echo urlencode($txStatus); ?>&payment_id=<?php echo urlencode($referenceId); ?>&payment_mode=<?php echo urlencode($paymentMode); ?>&payment_time=<?php echo urlencode($txTime); ?>";
        }
    }
    
    // Start the countdown
    updateCountdown();
    <?php endif; ?>
    </script>
</body>
</html>

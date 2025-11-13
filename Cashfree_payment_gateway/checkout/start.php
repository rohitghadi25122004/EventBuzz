<?php
// Initialize session
session_start();

// Debugging - log event name
error_log("[EVENT DEBUG] ===== PAYMENT START =====");
error_log("[EVENT DEBUG] Event name in start.php: " . ($_REQUEST['event_name'] ?? 'not set'));
error_log("[EVENT DEBUG] Request data: " . print_r($_REQUEST, true));

// Add a hardcoded fallback for testing if event_name is not set
$event_name = isset($_REQUEST['event_name']) ? $_REQUEST['event_name'] : '';

// If still empty, check for event_id and try to get name from database
if (empty($event_name) && isset($_REQUEST['event_id'])) {
    try {
        require '../../db.php';
        $stmt = $conn->prepare("SELECT name FROM events WHERE event_id = :event_id");
        $stmt->bindParam(':event_id', $_REQUEST['event_id']);
        $stmt->execute();
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($event && isset($event['name'])) {
            $event_name = $event['name'];
            error_log("[EVENT DEBUG] Retrieved event name from database using event_id: " . $event_name);
        }
    } catch (PDOException $e) {
        error_log("[EVENT DEBUG] Database error looking up event: " . $e->getMessage());
    }
}

// If still empty, try to get from URL parameters
if (empty($event_name) && isset($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    error_log("[EVENT DEBUG] Referrer URL: " . $referer);
    
    // Try to parse event name from URL
    if (preg_match('/event_name=([^&]+)/', $referer, $matches)) {
        $event_name = urldecode($matches[1]);
        error_log("[EVENT DEBUG] Extracted event name from referrer URL: " . $event_name);
    }
}

// Store event name in session (even if empty)
$_SESSION['current_event_name'] = $event_name;
error_log("[EVENT DEBUG] Stored event name in session: " . ($event_name ? $event_name : "EMPTY"));

// Create an emergency backup in case all else fails - get any event from the database
if (empty($event_name)) {
    try {
        if (!isset($conn)) { // Only require if not already done
            require '../../db.php';
        }
        
        $stmt = $conn->query("SELECT name FROM events LIMIT 1");
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($event && isset($event['name'])) {
            $event_name = $event['name'];
            $_SESSION['current_event_name'] = $event_name; // Update session
            error_log("[EVENT DEBUG] Emergency fallback to first event in database: " . $event_name);
        }
    } catch (PDOException $e) {
        error_log("[EVENT DEBUG] Database error in emergency fallback: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>z
    <title>Cashfree-PG TestForm</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to right, #4e54c8, #8f94fb);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            box-sizing: border-box;
            color: #333;
        }
        .container {
            background: #ffffff;
            padding: 40px 50px;
            border-radius: 24px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 700px;
            animation: fadeIn 0.8s ease-in-out;
            transition: transform 0.3s ease;
        }
        .container:hover { transform: scale(1.02); }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        h1 { text-align: center; color: #2c3e50; font-weight: 700; margin-bottom: 30px; animation: fadeInText 1.2s ease-in-out; }
        @keyframes fadeInText {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-group { margin-bottom: 25px; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 8px; color: #555; }
        .form-group input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ccc;
            border-radius: 12px;
            box-sizing: border-box;
            font-size: 14px;
        }
        .form-group input:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 8px rgba(106, 17, 203, 0.4);
            outline: none;
        }
        button {
            display: block;
            width: 100%;
            padding: 16px;
            background: linear-gradient(45deg, #6a11cb, #2575fc);
            color: white;
            font-size: 18px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
        }
        button:hover { background: linear-gradient(45deg, #5f0fbd, #1e63e9); transform: translateY(-2px); }
        @media (max-width: 480px) {
            .container { padding: 25px; }
            button { font-size: 16px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Online Payment Gateway</h1>

        <form id="redirectForm" method="post" action="request.php">
            <div class="form-group">
                <label>App ID:</label>
                <input name="appId" value="TEST10500998ab744e3170a581f62b9889900501" readonly />
            </div>

            <div class="form-group">
                <label>Order ID:</label>
                <input name="orderId" value="<?php echo 'ORDER-'.rand(111,999); ?>" readonly />
            </div>

            <div class="form-group">
                <label>Order Amount:</label>
                <?php 
                $amount = isset($_REQUEST['amount']) ? $_REQUEST['amount'] : '';
                ?>
                <input name="orderAmount" value="<?php echo htmlspecialchars($amount); ?>" readonly />
            </div>

            <div class="form-group">
                <label>Order Currency:</label>
                <input name="orderCurrency" value="INR" readonly />
            </div>

            <div class="form-group">
                <label>Event Name:</label>
                <input name="EventName" value="<?php echo htmlspecialchars($event_name); ?>" readonly />
            </div>

            <div class="form-group">
                <label>Name:</label>
                <?php
                $customerName = '';
                // Try to get user information from database if user is logged in
                if (isset($_SESSION['user_id'])) {
                    try {
                        require '../../db.php';
                        $stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = :user_id");
                        $stmt->bindParam(':user_id', $_SESSION['user_id']);
                        $stmt->execute();
                        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($userData) {
                            $customerName = $userData['full_name'];
                            $customerEmail = $userData['email'];
                            $customerPhone = $userData['phone'];
                        }
                    } catch (PDOException $e) {
                        // Silently handle error
                    }
                }
                ?>
                <input name="customerName" placeholder="Enter your name" value="<?php echo htmlspecialchars($customerName); ?>" required />
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input name="customerEmail" placeholder="Enter your email" value="<?php echo htmlspecialchars($customerEmail ?? ''); ?>" required />
            </div>

            <div class="form-group">
                <label>Phone:</label>
                <input name="customerPhone" placeholder="Enter your phone" value="<?php echo htmlspecialchars($customerPhone ?? ''); ?>" required />
            </div>

            <div class="form-group">
                <label>Return URL:</label>
                <input name="returnUrl" value="http://localhost/mt/Cashfree_payment_gateway/checkout/response.php" readonly />
            </div>

            <div class="form-group">
                <label>Notify URL:</label>
                <input name="notifyUrl" placeholder="Enter Notify URL (Ex. www.example.com)" />
            </div>

            <button type="submit">Proceed to Payment</button>
        </form>
    </div>
</body>
</html>

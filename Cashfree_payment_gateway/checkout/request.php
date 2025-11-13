<!DOCTYPE html>
<html>
<head>
  <title>Cashfree - Signature Generator</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

</head>
<body onload="document.frm1.submit()">


<?php 
// Initialize session
session_start();

error_log("[EVENT DEBUG] ===== PAYMENT REQUEST =====");
error_log("[EVENT DEBUG] SESSION data: " . print_r($_SESSION, true));
error_log("[EVENT DEBUG] POST data: " . print_r($_POST, true));

$mode = getenv('CASHFREE_MODE') ?: 'TEST'; //<------------ Change to TEST for test server, PROD for production

// Ensure $_POST values exist before using them
$appId = isset($_POST['appId']) ? $_POST['appId'] : getenv('CASHFREE_APP_ID');
$orderId = isset($_POST['orderId']) ? $_POST['orderId'] : '';
$orderAmount = isset($_POST['orderAmount']) ? $_POST['orderAmount'] : '';
$orderCurrency = isset($_POST['orderCurrency']) ? $_POST['orderCurrency'] : 'INR';
$customerName = isset($_POST['customerName']) ? $_POST['customerName'] : '';
$customerPhone = isset($_POST['customerPhone']) ? $_POST['customerPhone'] : '';
$customerEmail = isset($_POST['customerEmail']) ? $_POST['customerEmail'] : '';
$returnUrl = isset($_POST['returnUrl']) ? $_POST['returnUrl'] : '';
$notifyUrl = isset($_POST['notifyUrl']) ? $_POST['notifyUrl'] : '';

// Custom fields - Event Name is crucial!
$EventName = isset($_POST['EventName']) ? $_POST['EventName'] : '';
error_log("[EVENT DEBUG] Initial EventName from POST: " . ($EventName ? $EventName : "EMPTY"));

// If event name is empty, try to get it from session
if (empty($EventName) && isset($_SESSION['current_event_name']) && !empty($_SESSION['current_event_name'])) {
    $EventName = $_SESSION['current_event_name'];
    error_log("[EVENT DEBUG] Retrieved event name from session: " . $EventName);
}

// Still empty? Try to get from database
if (empty($EventName)) {
    error_log("[EVENT DEBUG] EventName still empty, trying database lookup");
    try {
        require '../../db.php';
        // Get any event from database as last resort
        $stmt = $conn->query("SELECT name FROM events LIMIT 1");
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($event && isset($event['name'])) {
            $EventName = $event['name'];
            $_SESSION['current_event_name'] = $EventName; // Update session
            error_log("[EVENT DEBUG] Fallback to first event in database: " . $EventName);
        } else {
            error_log("[EVENT DEBUG] No events found in database");
        }
    } catch (PDOException $e) {
        error_log("[EVENT DEBUG] Database error: " . $e->getMessage());
    }
}

error_log("[EVENT DEBUG] Final EventName value for payment: " . ($EventName ? $EventName : "STILL EMPTY"));

// Store in session for future reference
$_SESSION['current_payment'] = [
    'event_name' => $EventName,
    'order_id' => $orderId,
    'order_amount' => $orderAmount
];

$secretKey = getenv('CASHFREE_SECRET_KEY');

if (empty($appId) || empty($secretKey)) {
    error_log("[EVENT ERROR] Cashfree credentials are not configured");
    http_response_code(500);
    die("Cashfree payment gateway is not configured correctly.");
}

// Validate that required fields are not empty
if (empty($appId) || empty($orderId)) {
    die("Error: Missing required parameters.");
}

$postData = array( 
    "appId" => $appId, 
    "orderId" => $orderId, 
    "orderAmount" => $orderAmount, 
    "orderCurrency" => $orderCurrency, 
    "EventName" => $EventName, 
    "customerName" => $customerName, 
    "customerPhone" => $customerPhone, 
    "customerEmail" => $customerEmail,
    "returnUrl" => $returnUrl, 
    "notifyUrl" => $notifyUrl,
);

ksort($postData);
$signatureData = "";
foreach ($postData as $key => $value) {
    $signatureData .= $key . $value;
}
$signature = hash_hmac('sha256', $signatureData, $secretKey, true);
$signature = base64_encode($signature);

$url = ($mode == "PROD") ? "https://www.cashfree.com/checkout/post/submit" : "https://test.cashfree.com/billpay/checkout/post/submit";
?>
  <form action="<?php echo $url; ?>" name="frm1" method="post">
      <p>Please wait.......</p>
      <input type="hidden" name="signature" value='<?php echo $signature; ?>'/>
      <input type="hidden" name="EventName" value='<?php echo $EventName; ?>'/>
      <input type="hidden" name="orderCurrency" value='<?php echo $orderCurrency; ?>'/>
      <input type="hidden" name="customerName" value='<?php echo $customerName; ?>'/>
      <input type="hidden" name="customerEmail" value='<?php echo $customerEmail; ?>'/>
      <input type="hidden" name="customerPhone" value='<?php echo $customerPhone; ?>'/>
      <input type="hidden" name="orderAmount" value='<?php echo $orderAmount; ?>'/>
      <input type ="hidden" name="notifyUrl" value='<?php echo $notifyUrl; ?>'/>
      <input type ="hidden" name="returnUrl" value='<?php echo $returnUrl; ?>'/>
      <input type="hidden" name="appId" value='<?php echo $appId; ?>'/>
      <input type="hidden" name="orderId" value='<?php echo $orderId; ?>'/>
  </form>
</body>
</html>

<?php 
require 'session_init.php';
require 'db.php';
require 'header.php'; // Include header

if (!isset($_GET['event_name'])) {
    die("Invalid access.");
}

$event_name = urldecode($_GET['event_name']);
$eventDetails = null;

try {
    $stmt = $conn->prepare("SELECT * FROM events WHERE name = :event_name");
    $stmt->bindParam(':event_name', $event_name);
    $stmt->execute();
    $eventDetails = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$eventDetails) {
        die("Event not found.");
    }
} catch (PDOException $e) {
    die("Error fetching event details: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    die("You must be logged in to view your ticket.");
}

$stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    die("User details not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Ticket</title>
    <link rel="stylesheet" href="style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 50%;
            margin: 50px auto;
            padding: 20px;
            background: white;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            border-radius: 10px;
        }

        h2 {
            color: #333;
        }

        .ticket-box {
            border: 2px dashed #4CAF50;
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
            background-color: #f8fff8;
        }

        p {
            font-size: 16px;
            color: #555;
        }

        .free-event {
            color: green;
            font-weight: bold;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        .btn:hover {
            background: #45a049;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Event Ticket - <?= htmlspecialchars($user['full_name']) ?></h2>
    <div class="ticket-box">
        <p><strong>Event:</strong> <?= htmlspecialchars($eventDetails['name']) ?></p>
        <p><strong>Date:</strong> <?= htmlspecialchars($eventDetails['start_date']) ?> to <?= htmlspecialchars($eventDetails['end_date']) ?></p>
        <p><strong>Location:</strong> <?= htmlspecialchars($eventDetails['location']) ?></p>
        <p><strong>Attendee:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        
        <?php 
        // Get payment details from bookings table
        $stmt = $conn->prepare("SELECT payment_status, payment_id, payment_mode, payment_time FROM bookings WHERE user_id = :user_id AND event_name = :event_name ORDER BY booking_date DESC LIMIT 1");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':event_name', $eventDetails['name']);
        $stmt->execute();
        $paymentDetails = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($paymentDetails) {
            echo "<p><strong>Payment Status:</strong> " . htmlspecialchars($paymentDetails['payment_status'] ?? 'Pending') . "</p>";
            if ($paymentDetails['payment_id']) {
                echo "<p><strong>Payment ID:</strong> " . htmlspecialchars($paymentDetails['payment_id']) . "</p>";
            }
            if ($paymentDetails['payment_mode']) {
                echo "<p><strong>Payment Mode:</strong> " . htmlspecialchars($paymentDetails['payment_mode']) . "</p>";
            }
            if ($paymentDetails['payment_time']) {
                echo "<p><strong>Payment Time:</strong> " . htmlspecialchars($paymentDetails['payment_time']) . "</p>";
            }
        }
        
        $order_amount = isset($eventDetails['amount']) && is_numeric($eventDetails['amount']) 
            ? number_format($eventDetails['amount'], 2, '.', '') 
            : "0.00";
        ?>
        <p><strong>Amount:</strong> ₹<?= htmlspecialchars($order_amount) ?></p>
    </div>

    <div class="action-buttons">
        <a href="generate_certificate.php?event_name=<?= urlencode($eventDetails['name']) ?>" class="btn">
            <i class="fas fa-certificate"></i> View Certificate
        </a>
        <button onclick="window.print()" class="btn">
            <i class="fas fa-print"></i> Print Ticket
        </button>
    </div>
</div>

</body>
</html>
<?php require 'footer.php'; ?>

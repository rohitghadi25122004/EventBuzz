<?php 
require 'session_init.php';
require 'db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

$eventDetails = null;
$errorMessage = "";
$successMessage = "";
$user_id = $_SESSION['user_id'] ?? null;

// Fetch event details based on user selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_name']) && !empty($_POST['event_name'])) {
    $event_name = trim($_POST['event_name']);

    try {
        // Fetch event details
        $stmt = $conn->prepare("SELECT * FROM events WHERE name = :event_name");
        $stmt->bindParam(':event_name', $event_name);
        $stmt->execute();
        $eventDetails = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$eventDetails) {
            $errorMessage = "Event not found.";
        }
    } catch (PDOException $e) {
        $errorMessage = "Error fetching event details: " . $e->getMessage();
    }
}

// Handle booking confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking']) && $eventDetails) {
    if (!$user_id) {
        $errorMessage = "You must be logged in to book an event.";
    } else {
        try {
            $is_payable = (int) $eventDetails['is_payable']; // Fetch if event requires payment

            // Insert booking into the database
            $stmt = $conn->prepare("INSERT INTO bookings (event_name, user_id, is_payable) VALUES (:event_name, :user_id, :is_payable)");
            $stmt->bindParam(':event_name', $eventDetails['name']);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':is_payable', $is_payable);

            if ($stmt->execute()) {
                $successMessage = "Event booked successfully! A confirmation email will be sent to you shortly.";

                // Fetch user email
                $stmt = $conn->prepare("SELECT email, full_name FROM users WHERE id = :user_id");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    throw new Exception("User email not found.");
                }

                sendEmail(
                    $user['email'],
                    $user['full_name'],
                    $eventDetails,
                    "Booking Confirmation",
                    "Thank you for booking the event <strong>{$eventDetails['name']}</strong>!"
                );
            } else {
                $errorMessage = "Could not complete the booking.";
            }
        } catch (Exception $e) {
            $errorMessage = "Error: " . $e->getMessage();
        }
    }
}

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking']) && $eventDetails) {
    try {
        $stmt = $conn->prepare("DELETE FROM bookings WHERE event_name = :event_name AND user_id = :user_id");
        $stmt->bindParam(':event_name', $eventDetails['name']);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $successMessage = "Booking canceled successfully! A confirmation email will be sent to you.";

            // Fetch user email
            $stmt = $conn->prepare("SELECT email, full_name FROM users WHERE id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new Exception("User email not found.");
            }

            sendEmail(
                $user['email'],
                $user['full_name'],
                $eventDetails,
                "Booking Cancellation",
                "Your booking for the event <strong>{$eventDetails['name']}</strong> has been canceled."
            );
        } else {
            $errorMessage = "Could not cancel the booking.";
        }
    } catch (Exception $e) {
        $errorMessage = "Error: " . $e->getMessage();
    }
}

// Function to send email
function sendEmail($to, $username, $eventDetails, $subject, $message) {
    global $mail;

    try {
        // PHPMailer SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';  
        $mail->SMTPAuth = true;
        $mail->Username = 'rohitghadi66@gmail.com'; // SMTP username
        $mail->Password = 'uviq bbff qcpu ljjy'; // SMTP password$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('your-email@gmail.com', 'LocalBuzzz');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = "<p>Dear {$username},</p>
                       <p>{$message}</p>
                       <p>Event Date: {$eventDetails['start_date']} to {$eventDetails['end_date']}</p>
                       <p>Location: {$eventDetails['location']}</p>
                       <p>Best Regards,<br>LocalBuzzz Team</p>";

        if ($mail->send()) {
            error_log("Email sent successfully to: $to");
        } else {
            error_log("Email error: " . $mail->ErrorInfo);
        }
    } catch (Exception $e) {
        error_log("Exception: " . $e->getMessage());
    }
}

// Display messages using JavaScript alerts
if (!empty($errorMessage)) {
    echo "<script>alert('$errorMessage');</script>";
}
if (!empty($successMessage)) {
    echo "<script>alert('$successMessage');</script>";
}
?>



<?php
require 'db.php';

$event_name = isset($_GET['event']) ? urldecode($_GET['event']) : null;
$eventDetails = null;
$errorMessage = "";

if ($event_name) {
    try {
        // Fetch event details
        $stmt = $conn->prepare("SELECT * FROM events WHERE name = :event_name");
        $stmt->bindParam(':event_name', $event_name);
        $stmt->execute();
        $eventDetails = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$eventDetails) {
            $errorMessage = "Event not found.";
        }
    } catch (PDOException $e) {
        $errorMessage = "Error fetching event details: " . $e->getMessage();
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Event- LocalBuzzz</title>
    <link rel="stylesheet" href="style.css">
    <?php include 'header.php'; ?>
  
    <style>
    body {
      /* background: linear-gradient(135deg, #ff6f61, #ffcc00); */
      color: #333;
      justify-content: center;
      align-items: center;
     
    }
    .form-container {
        
        margin-top:100px;
        margin-left:380px;
        width: 600px;
        position: fixed;
        padding: 20px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.9);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        position: relative;
        margin-bottom:250px;
    }

    .form-container h2 {
        text-align: center;
        color: #ff6f61;
        margin-bottom: 20px;
    }

    .form-container form {
      display: flex;
      flex-direction: column;
    }

    .form-container label {
        margin-bottom: 8px;
        font-weight: bold;
    }

    .form-container input,
    .form-container textarea,
    .form-container select {
      margin-bottom: 15px;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 5px;
      font-size: 16px;
    }

    .form-container button {
        
      padding: 10px 15px;
      background: #ff6f61;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      cursor: pointer;
      margin:10px;
      transition: background 0.3s ease;
    }

    .form-container button:hover {
        background-color: #ffcc00; 

        border-radius: 8px;
        transition: all 0.3s ease-in-out;
    }
    #qrCodeField {
      display: none;
    }


.button-wrapper {
    display: flex;
}

.button-wrapper button {
    padding: 10px 15px;
    background: #ff6f61;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.button-wrapper button:hover {
    background-color: #ffcc00;
    border-radius: 8px;
    transition: all 0.3s ease-in-out;
}


       
 
  </style>



 
</head>
<body>

<div class="form-container">
    <h2>Book Event</h2>
  
    <form action="frmbook_event.php" method="POST">
    <label for="event_name">Select Event:</label>
<select name="event_name" id="event_name" required>
    <option value="">-- Select Event --</option>
    <?php
    try {
        $stmt = $conn->query("SELECT name FROM events");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $selected = ($event_name && $event_name === $row['name']) ? 'selected' : '';
            echo "<option value=\"" . htmlspecialchars($row['name']) . "\" $selected>" . htmlspecialchars($row['name']) . "</option>";
        }
    } catch (PDOException $e) {
        echo "<option value=\"\">Error loading events</option>";
    }
    ?>
</select>

        <button type="submit">View Event Details</button>
    </form>

    <?php if ($eventDetails): ?>
        <div class="event-details">
            <h3><?= htmlspecialchars($eventDetails['name']) ?></h3>
            <img src="<?= htmlspecialchars($eventDetails['image']) ?>" alt="Event Image" style="width: 100%">
            <p><strong>Description:</strong> <?= htmlspecialchars($eventDetails['description']) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($eventDetails['start_date']) ?> to <?= htmlspecialchars($eventDetails['end_date']) ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($eventDetails['location']) ?></p>
            <?php if (!empty($eventDetails['is_payable']) && strtolower($eventDetails['is_payable']) === "payable"): ?>
                <div class="qr-code">
                    <p><strong>Event is Payable</strong></p>
                    <p><strong>Amount:</strong> Rs <?= htmlspecialchars($eventDetails['amount']) ?></p>
                </div>
            <?php else: ?>
                <div class="non-payable">
                    <p><strong>Event is Not Payable</strong></p>
                </div>
            <?php endif; ?> 

            <?php if (!empty($eventDetails['is_payable']) && strtolower($eventDetails['is_payable']) === "payable"): ?>
    <form action="frmbook_event.php" method="POST">
        <div class="button-wrapper">
            <input type="hidden" name="event_name" value="<?= htmlspecialchars($eventDetails['name']) ?>">
            <!-- <button type="button" onclick="location.href='Cashfree_payment_gateway/checkout/start.php'" name="Pay">
                Payment
            </button> -->
            <button type="submit" name="confirm_booking">Confirm Booking</button>
            <button type="submit" name="cancel_booking">Cancel Booking</button>
            <!-- <button type="button" name="btnCancel" onclick="resetForm()">Clear</button> -->
        </div>
    </form>
<?php else: ?>
    <p style="color: red; font-weight: bold; text-align: center;">This event is free and does not require booking.</p>
<?php endif; ?>

        </div>
    <?php endif; ?>
</div>

<script>
function resetForm() {
    document.querySelector('form').reset(); // Reset all form fields
    document.getElementById('event_name').selectedIndex = 0; // Reset event selection
    
    // Hide the event details container
    const eventDetails = document.querySelector('.event-details');
    if (eventDetails) {
        eventDetails.style.display = 'none';
    }
}
</script>

<?php include 'footer.php'; ?>
</body>
</html> 

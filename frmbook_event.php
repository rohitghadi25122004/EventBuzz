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
            // Verify user exists in the database before proceeding
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = :user_id");
            $check_stmt->bindParam(':user_id', $user_id);
            $check_stmt->execute();
            
            if (!$check_stmt->fetch()) {
                $errorMessage = "Invalid user account. Please log out and log in again.";
            } else {
                $is_payable = (strtolower($eventDetails['is_payable']) === "payable") ? 1 : 0;
                $ticket_price = $eventDetails['amount'] ?? 0;

                // Check if user already has a booking for this event
                $check_booking = $conn->prepare("SELECT booking_id FROM bookings WHERE event_name = :event_name AND user_id = :user_id");
                $check_booking->bindParam(':event_name', $eventDetails['name']);
                $check_booking->bindParam(':user_id', $user_id);
                $check_booking->execute();
                
                if ($check_booking->fetch()) {
                    $errorMessage = "You already have a booking for this event.";
                } else {
                    // Insert booking into the database
                    $stmt = $conn->prepare("INSERT INTO bookings (event_name, user_id, is_payable, amount) 
                    VALUES (:event_name, :user_id, :is_payable, :ticket_price)");

                    $stmt->bindParam(':event_name', $eventDetails['name']);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':is_payable', $is_payable);
                    $stmt->bindParam(':ticket_price', $ticket_price);

                    if ($stmt->execute()) {
                        sendEmail($mail, $user_id, "confirmation", $eventDetails, $ticket_price);
                        
                        // Get the booking ID for reference
                        $booking_id = $conn->lastInsertId();
                        
                        if (!empty($eventDetails['is_payable']) && strtolower($eventDetails['is_payable']) === "payable" && !empty($ticket_price)) {
                            // Get user details for payment
                            $user_stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = :user_id");
                            $user_stmt->bindParam(':user_id', $user_id);
                            $user_stmt->execute();
                            $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
                            
                            // Log payment redirection
                            error_log("Redirecting to payment gateway: Event: " . $eventDetails['name'] . 
                                      ", Event ID: " . $eventDetails['event_id'] . 
                                      ", Amount: " . $ticket_price);
                            
                            // Redirect directly to payment gateway with ALL necessary info
                            header("Location: Cashfree_payment_gateway/checkout/start.php?" . 
                                   "event_name=" . urlencode($eventDetails['name']) .
                                   "&event_id=" . urlencode($eventDetails['event_id']) .
                                   "&amount=" . urlencode($ticket_price) .
                                   "&customer_name=" . urlencode($user_data['full_name']) .
                                   "&customer_email=" . urlencode($user_data['email']) .
                                   "&customer_phone=" . urlencode($user_data['phone']));
                            exit();
                        } else {
                            // For free events, go to ticket generation
                            header("Location: generate_ticket.php?event_name=" . urlencode($eventDetails['name']) .
                            "&event_id=" . urlencode($eventDetails['event_id']) .
                            "&user_id=" . urlencode($user_id) .
                            "&amount=0");
                            exit();
                        }
                    } else {
                        $errorMessage = "Could not complete the booking.";
                    }
                }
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

            sendEmail($mail, $user_id, "cancellation", $eventDetails);
        } else {
            $errorMessage = "Could not cancel the booking.";
        }
    } catch (Exception $e) {
        $errorMessage = "Error: " . $e->getMessage();
    }
}

// Function to send email notifications
function sendEmail($mail, $user_id, $type, $eventDetails, $ticket_price = 0) {
    global $conn, $successMessage, $errorMessage;

    try {
        // Fetch user email
        $stmt = $conn->prepare("SELECT email, full_name FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            throw new Exception("User email not found.");
        }

        $to = $user['email'];
        $username = $user['full_name'];

        // PHPMailer SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'rohitghadi66@gmail.com'; // SMTP username
        $mail->Password = 'uviq bbff qcpu ljjy'; // SMTP password$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('no-reply@localbuzzz.com', 'LocalBuzzz');
        $mail->addAddress($to);
        $mail->isHTML(true);

        if ($type === "confirmation") {
            $mail->Subject = "Event Booking Confirmation";
            $mail->Body = "<p>Dear {$username},</p>
                           <p>Thank you for booking the event <strong>{$eventDetails['name']}</strong>!</p>
                           <p>Event Date: {$eventDetails['start_date']} to {$eventDetails['end_date']}</p>
                           <p>Location: {$eventDetails['location']}</p>
                           <p>Ticket Price: Rs" . number_format($ticket_price, 2) . "</p>
                           <p>Best Regards,<br>LocalBuzzz Team</p>";
        } else {
            $mail->Subject = "Event Booking Cancellation";
            $mail->Body = "<p>Dear {$username},</p>
                           <p>Your booking for the event <strong>{$eventDetails['name']}</strong> has been canceled.</p>
                           <p>Event Date: {$eventDetails['start_date']} to {$eventDetails['end_date']}</p>
                           <p>Location: {$eventDetails['location']}</p>
                           <p>We hope to see you at another event soon!</p>
                           <p>Best Regards,<br>LocalBuzzz Team</p>";
        }

        if ($mail->send()) {
            $successMessage .= " Email sent successfully to: $to";
        } else {
            $errorMessage .= " Email error: " . $mail->ErrorInfo;
        }
    } catch (Exception $e) {
        $errorMessage .= " Email sending error: " . $e->getMessage();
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
    color: #333;
    justify-content: center;
    align-items: center;
}

.form-container {
    margin-top: 100px;
    margin-left: 380px;
    width: 600px;
    position: fixed;
    padding: 20px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    position: relative;
    margin-bottom: 250px;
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
    margin: 10px;
    transition: background 0.3s ease;
}

.form-container button:hover {
    background-color: #ffcc00;
    border-radius: 8px;
    transition: all 0.3s ease-in-out;
}

.button-wrapper {
    display: flex;
    justify-content: center; /* Centers buttons properly */
    align-items: center;
    gap: 10px; /* Space between buttons */
    flex-wrap: wrap; /* Ensures responsiveness */
}

.button-wrapper button {
    flex: 1; /* Makes buttons equal width */
    min-width: 120px; /* Ensures buttons are not too small */
    max-width: 180px; /* Prevents overly wide buttons */
    text-align: center;
}

.button-wrapper button:hover {
    background-color: #ffcc00;
    border-radius: 8px;
    transition: all 0.3s ease-in-out;
}

#qrCodeField {
    display: none;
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
                    $selected = (isset($eventDetails) && $eventDetails['name'] === $row['name']) ? 'selected' : '';
                    echo "<option value=\"" . htmlspecialchars($row['name']) . "\" $selected>" . htmlspecialchars($row['name']) . "</option>";
                }
            } catch (PDOException $e) {
                echo "<option value=\"\">Error loading events</option>";
            }
            ?>
        </select>
        <button type="submit">View Event Details</button>
    </form>

    <?php if (!empty($eventDetails)): ?>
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

                <div class="button-wrapper">
                    <form action="Cashfree_payment_gateway/checkout/start.php" method="POST">
                        <input type="hidden" name="event_id" value="<?= htmlspecialchars($eventDetails['event_id']) ?>">
                        <input type="hidden" name="event_name" value="<?= htmlspecialchars($eventDetails['name']) ?>">
                        <input type="hidden" name="order_amount" value="<?= htmlspecialchars($eventDetails['amount']) ?>"> 
                        <input type="hidden" name="order_currency" value="INR">
                        <!-- <button type="submit" name="Pay">Proceed to Payment</button> -->
                    </form>

                    <form action="frmbook_event.php" method="POST">
                        <input type="hidden" name="event_name" value="<?= htmlspecialchars($eventDetails['name']) ?>">
                        <button type="submit" name="confirm_booking">Confirm Booking</button>
                        <button type="submit" name="cancel_booking">Cancel Booking</button>
                    </form>

                    <!-- <button type="button" name="btnCancel" onclick="resetForm()">Clear</button> -->
                </div>

            <?php else: ?>
                <div class="non-payable">
                    <p><strong>Event is Not Payable</strong></p>
                </div>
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

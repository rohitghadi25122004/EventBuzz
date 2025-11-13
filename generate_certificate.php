<?php 
require 'session_init.php';
require 'db.php';
require 'header.php'; // Include header

// Get certificate parameters
$event_name = isset($_GET['event_name']) ? urldecode($_GET['event_name']) : null;
$payment_status = isset($_GET['payment_status']) ? urldecode($_GET['payment_status']) : null;
$payment_id = isset($_GET['payment_id']) ? urldecode($_GET['payment_id']) : null;
$payment_mode = isset($_GET['payment_mode']) ? urldecode($_GET['payment_mode']) : null;
$payment_time = isset($_GET['payment_time']) ? urldecode($_GET['payment_time']) : null;

// If no event name was provided, redirect to home
if (!$event_name) {
    echo "<script>alert('No event specified'); window.location.href='index.php';</script>";
    exit;
}

// Fetch event details
try {
    $stmt = $conn->prepare("SELECT * FROM events WHERE name = :event_name");
    $stmt->bindParam(':event_name', $event_name);
    $stmt->execute();
    $eventDetails = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$eventDetails) {
        echo "<script>alert('Event not found'); window.location.href='index.php';</script>";
        exit;
    }
} catch (PDOException $e) {
    die("Error fetching event details: " . $e->getMessage());
}

// Get user details if logged in, otherwise use payment details
$user_id = $_SESSION['user_id'] ?? null;
$user = null;

if ($user_id) {
    try {
        $stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Silently handle error
    }
}

// Generate a certificate ID
$certificateId = 'CERT-' . substr(md5($event_name . ($user_id ?? 'guest') . time()), 0, 10);

// Format date
$formattedDate = date('d F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Certificate - <?= htmlspecialchars($eventDetails['name']) ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.3/html2pdf.bundle.min.js"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            width: 85%;
            max-width: 800px;
            margin: 100px auto 50px auto;
            background: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            overflow: hidden;
        }
        
        #certificate-container {
            padding: 20px;
            background: #fff;
            position: relative;
        }

        .certificate {
            border: 20px solid #f0c419;
            padding: 30px;
            text-align: center;
            position: relative;
            background: linear-gradient(135deg, #ffffff 0%, #f9f9f9 100%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .certificate::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="none" stroke="rgba(0,0,0,0.05)" stroke-width="1"/></svg>');
            opacity: 0.3;
            background-size: 100px;
            pointer-events: none;
            z-index: 0;
        }

        .certificate-header {
            margin-bottom: 20px;
        }

        .certificate-title {
            font-size: 32px;
            color: #4a4a4a;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 5px;
            text-shadow: 1px 1px 1px rgba(0,0,0,0.1);
            position: relative;
            z-index: 1;
        }

        .certificate-subtitle {
            font-size: 20px;
            color: #6c757d;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .certificate-body {
            margin: 30px 0;
            position: relative;
            z-index: 1;
        }

        .certificate-name {
            font-size: 28px;
            font-weight: 700;
            color: #343a40;
            margin: 15px 0;
            font-family: 'Brush Script MT', cursive;
        }

        .certificate-text {
            font-size: 18px;
            line-height: 1.6;
            margin: 20px 0;
        }

        .certificate-event {
            font-size: 22px;
            font-weight: 600;
            color: #495057;
            margin: 15px 0;
        }

        .certificate-date {
            font-size: 16px;
            color: #6c757d;
            margin-top: 30px;
        }

        .certificate-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            position: relative;
            z-index: 1;
        }

        .certificate-signature {
            text-align: center;
            flex: 1;
            position: relative;
        }

        .signature-line {
            width: 80%;
            max-width: 200px;
            height: 1px;
            background: #000;
            margin: 10px auto;
        }

        .certificate-id {
            position: absolute;
            bottom: 10px;
            right: 15px;
            font-size: 14px;
            color: #6c757d;
            font-style: italic;
        }

        .certificate-seal {
            position: absolute;
            bottom: 30px;
            right: 30px;
            width: 100px;
            height: 100px;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="none" stroke="rgba(240,196,25,0.7)" stroke-width="2"/><circle cx="50" cy="50" r="35" fill="none" stroke="rgba(240,196,25,0.5)" stroke-width="4"/><text x="50" y="55" text-anchor="middle" fill="rgba(240,196,25,0.7)" font-size="12">CERTIFIED</text></svg>');
            background-repeat: no-repeat;
            opacity: 0.8;
            transform: rotate(-15deg);
        }

        .btn-container {
            text-align: center;
            margin: 25px 0;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #f0c419;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(50, 50, 93, 0.11), 0 1px 3px rgba(0, 0, 0, 0.08);
            margin: 0 10px;
        }

        .btn:hover {
            background-color: #e5b800;
            transform: translateY(-2px);
        }

        .btn i {
            margin-right: 8px;
        }

        @media print {
            .btn-container, header, footer {
                display: none;
            }
            
            .container {
                box-shadow: none;
                width: 100%;
                margin: 0;
            }
        }

        .payment-details {
            margin-top: 20px;
            padding: 15px;
            background: rgba(240, 196, 25, 0.1);
            border-radius: 8px;
        }
        
        .payment-info {
            font-size: 16px;
            color: #495057;
            margin-top: 10px;
        }
        
        .payment-info p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
<div class="container">
    <div id="certificate-container">
        <div class="certificate">
            <div class="certificate-header">
                <div class="certificate-title">Certificate of Participation</div>
                <div class="certificate-subtitle">LocalBuzzz Events</div>
            </div>
            
            <div class="certificate-body">
                <div class="certificate-text">This is to certify that</div>
                <div class="certificate-name"><?= htmlspecialchars($user['full_name'] ?? 'Guest') ?></div>
                <div class="certificate-text">has successfully participated in</div>
                <div class="certificate-event"><?= htmlspecialchars($eventDetails['name']) ?></div>
                <div class="certificate-text">held on</div>
                <div class="certificate-date"><?= htmlspecialchars($eventDetails['start_date']) ?> to <?= htmlspecialchars($eventDetails['end_date']) ?></div>
                
                <?php 
                // Get payment details from bookings table
                $stmt = $conn->prepare("SELECT payment_status, payment_id, payment_mode, payment_time FROM bookings WHERE user_id = :user_id AND event_name = :event_name ORDER BY booking_date DESC LIMIT 1");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':event_name', $eventDetails['name']);
                $stmt->execute();
                $paymentDetails = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($paymentDetails && $paymentDetails['payment_status'] === 'SUCCESS') {
                    echo '<div class="payment-details">';
                    echo '<div class="certificate-text">Payment Details:</div>';
                    echo '<div class="payment-info">';
                    echo '<p><strong>Amount:</strong> ₹' . htmlspecialchars($eventDetails['amount']) . '</p>';
                    echo '<p><strong>Payment ID:</strong> ' . htmlspecialchars($paymentDetails['payment_id']) . '</p>';
                    echo '<p><strong>Payment Mode:</strong> ' . htmlspecialchars($paymentDetails['payment_mode']) . '</p>';
                    echo '<p><strong>Payment Time:</strong> ' . htmlspecialchars($paymentDetails['payment_time']) . '</p>';
                    echo '</div>';
                    echo '</div>';
                }
                ?>
            </div>
            
            <div class="certificate-footer">
                <div class="certificate-signature">
                    <div class="signature-line"></div>
                    <div>Event Organizer</div>
                </div>
                
                <div class="certificate-signature">
                    <div class="signature-line"></div>
                    <div>LocalBuzzz Director</div>
                </div>
            </div>
            
            <div class="certificate-id">Certificate ID: <?= htmlspecialchars($certificateId) ?></div>
            <div class="certificate-seal"></div>
        </div>
    </div>
</div>

<div class="btn-container">
    <button class="btn" id="downloadBtn">
        <i class="fas fa-download"></i> Download Certificate
    </button>
    
    <a href="generate_ticket.php?event_name=<?= urlencode($event_name) ?>&payment_status=<?= urlencode($payment_status) ?>&payment_id=<?= urlencode($payment_id) ?>" class="btn">
        <i class="fas fa-ticket-alt"></i> View Ticket
    </a>
    
    <a href="index.php" class="btn" style="background-color: #6c757d; color: white;">
        <i class="fas fa-home"></i> Back to Home
    </a>
</div>

<script>
document.getElementById('downloadBtn').addEventListener('click', function() {
    const element = document.getElementById('certificate-container');
    
    const opt = {
        margin: [0, 0, 0, 0],
        filename: 'event-certificate-<?= htmlspecialchars($certificateId) ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };
    
    // Generate PDF
    html2pdf().set(opt).from(element).save();
});
</script>
</body>
</html>
<?php require 'footer.php'; ?> 
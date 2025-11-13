<?php
require 'session_init.php';
require 'db.php';

function sendSMSNotification($numbers, $message) {
  $apiKey = "3F4b0MzO0k1RMBkPJ2iPfJLyIp70ofrpnnL2r2k9q0KsX8356Y4XYs6udFTR"; // 🔴 Replace with actual API key

  $url = "https://www.fast2sms.com/dev/bulkV2";

  $data = [
      "route" => "q",
      "message" => $message,
      "language" => "english",
      "flash" => "0",
      "numbers" => $numbers,
  ];

  $headers = [
      "authorization: " . $apiKey,
      "Content-Type: application/json"
  ];

  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

  $response = curl_exec($ch);
  curl_close($ch);

  return $response;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $time = $_POST['time'];
    $location = $_POST['location'];
    $is_payable = $_POST['is_payable'];
    $created_by = $_SESSION['user_id'];
    $amount = ($is_payable === 'payable' && isset($_POST['amount'])) ? $_POST['amount'] : null;

    $imagePath = null;
    $qrCodePath = null;

    // Handle event image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = basename($_FILES['image']['name']);
        $imagePath = $uploadDir . $fileName;

        if (!move_uploaded_file($fileTmpPath, $imagePath)) {
            echo "<script>alert('Failed to upload the event image.!');</script>";
            exit();
        }
    }

    // Handle QR code upload if event is payable
    if ($is_payable === 'payable' && isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
        $qrTmpPath = $_FILES['qr_code']['tmp_name'];
        $qrFileName = basename($_FILES['qr_code']['name']);
        $qrCodePath = $uploadDir . $qrFileName;

        if (!move_uploaded_file($qrTmpPath, $qrCodePath)) {
            echo "<script>alert('Failed to upload the QR code.!');</script>";
            exit();
        }
    }

    try {
      // $stmt = $conn->prepare("INSERT INTO events (name, description, start_date, end_date, time, location, is_payable,amount, image, qr_code, created_by) 
      //                         VALUES (:name, :description, :start_date, :end_date, :time, :location, :is_payable, :amount,:image, :qr_code, :created_by)");
      // $stmt->bindParam(':name', $name);
      // $stmt->bindParam(':description', $description);
      // $stmt->bindParam(':start_date', $start_date);
      // $stmt->bindParam(':end_date', $end_date);
      // $stmt->bindParam(':time', $time);
      // $stmt->bindParam(':location', $location);
      // $stmt->bindParam(':is_payable', $is_payable);
      // $stmt->bindParam(':amount', $amount);
      // $stmt->bindParam(':image', $imagePath);
      // $stmt->bindParam(':qr_code', $qrCodePath);
      // $stmt->bindParam(':created_by', $created_by);
  
      $stmt = $conn->prepare("INSERT INTO events (name, description, start_date, end_date, time, location, is_payable, amount, image, qr_code, created_by) 
                        VALUES (:name, :description, :start_date, :end_date, :time, :location, :is_payable, :amount, :image, :qr_code, :created_by)");
$stmt->bindParam(':name', $name);
$stmt->bindParam(':description', $description);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->bindParam(':time', $time);
$stmt->bindParam(':location', $location);
$stmt->bindParam(':is_payable', $is_payable);
$stmt->bindParam(':amount', $amount);  // Will be NULL if 'free'
$stmt->bindParam(':image', $imagePath);
$stmt->bindParam(':qr_code', $qrCodePath);  // Will be NULL if 'free'
$stmt->bindParam(':created_by', $created_by);

      if ($stmt->execute()) {
          try {
              // Fetch all users who should be notified
              $userQuery = $conn->query("SELECT phone FROM users WHERE phone IS NOT NULL");
              $users = $userQuery->fetchAll(PDO::FETCH_COLUMN);
      
              if ($users) {
                  // Prepare SMS Content
                  $smsMessage = "📢 New Event Created! 🎉\n\nEvent: $name\nDate: $start_date - $end_date\nTime: $time\nLocation: $location\nDetails: $description";
      
                  // Convert users array to a comma-separated list
                  $recipientNumbers = implode(",", $users);
      
                  // Send SMS Notification
                  if (!sendSMSNotification($recipientNumbers, $smsMessage)) {
                      throw new Exception("SMS notification failed to send.");
                  }
              }
      
              echo "<script>alert('Event created successfully! Users have been notified.'); window.location.href='index.php';</script>";
          } catch (Exception $e) {
              error_log("SMS Error: " . $e->getMessage()); // Log SMS error
              echo "<script>alert('Event created, but failed to send SMS notifications.'); window.location.href='index.php';</script>";
          }
      } else {
          throw new Exception("Database insertion failed: " . implode(", ", $stmt->errorInfo()));
      }
  } catch (Exception $e) {
      error_log("Event Creation Error: " . $e->getMessage()); // Log database error
      echo "<script>alert('Error creating event: " . $e->getMessage() . "');</script>";
  }
  
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Event - LocalBuzzz</title>
  <link rel="stylesheet" href="style.css">
</head>
<style>
    body {
      /* background: linear-gradient(135deg, #ff6f61, #ffcc00); */
      color: #333;
      justify-content: center;
      align-items: center;
      margin-top: 60px;
      font-family: 'Arial', sans-serif;
      animation: fadeIn 1s ease-in;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    .form-container {
      width: 90%;
      max-width: 600px;
      padding: 30px;
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      margin-top: 80px;
      transition: transform 0.3s ease;
    }

    .form-container:hover {
      transform: translateY(-5px);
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
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: 10px;
      font-size: 16px;
      transition: box-shadow 0.3s ease;
    }

    .form-container input:focus,
    .form-container textarea:focus,
    .form-container select:focus {
      box-shadow: 0 0 8px #ff6f61;
      outline: none;
    }

    .form-container button {
      padding: 14px;
      background: #ff6f61;
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 18px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .form-container button:hover {
      background-color: #ffcc00;
      transform: scale(1.05);
    }

    .main-content {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      width: 100%;
    }

    #qrCodeField {
      display: none;
    }

    .file-input {
      position: relative;
      overflow: hidden;
      display: inline-block;
      cursor: pointer;
    }

    .file-input input {
      position: absolute;
      left: 0;
      top: 0;
      opacity: 0;
    }

    .file-label {
      padding: 10px 15px;
      border: 2px dashed #ff6f61;
      border-radius: 10px;
      cursor: pointer;
      transition: background 0.3s;
    }

    .file-label:hover {
      background: #fff3e0;
    }
</style>
<body>
<?php include 'header.php'; ?>
<div class="main-content">
  <div class="form-container">
    <h2>Create Event</h2>

    <form action="" method="POST" enctype="multipart/form-data">
      <label for="name">Event Name:</label>
      <input type="text" id="name" name="name" required>

      <label for="description">Description:</label>
      <textarea id="description" name="description" rows="4" required></textarea>

      <label for="start_date">Start Date:</label>
      <input type="date" id="start_date" name="start_date" required>

      <label for="end_date">End Date:</label>
      <input type="date" id="end_date" name="end_date" required>

      <label for="time">Time:</label>
      <input type="time" id="time" name="time" required>

      <label for="location">Location:</label>
      <input type="text" id="location" name="location" required>

      <label for="is_payable">Event Type:</label>
      <select id="is_payable" name="is_payable" onchange="toggleQRCode()" required>
        <option value="free">Free</option>
        <option value="payable">Payable</option>
      </select>

      <label for="image">Event Image:</label>
      <div class="file-input">
        <input type="file" id="image" name="image" required>
        <span class="file-label">Choose Image</span>
      </div>
      <div id="amountField" class="amount" style="margin-top: 15px; display: none;">
  <label for="amount">Amount:</label>
  <input type="number" id="amount" name="amount" step="0.01">
</div>


      <div id="qrCodeField">
        <label for="qr_code">QR Code (For Payable Events):</label>
        <div class="file-input">
          <input type="file" id="qr_code" name="qr_code">
          <span class="file-label">Choose QR Code</span>
        </div>
      </div>

      <button type="submit">Create Event</button>
    </form>
  </div>
</div>
<style>
  .amount {
  margin-top: 15px; /* Adds space above */
  width: 100%;
}

.amount input {
  width: 100%; /* Makes the input field full width */
  padding: 12px; /* Matches other inputs */
  border: 1px solid #ccc;
  border-radius: 10px;
  font-size: 16px;
  transition: box-shadow 0.3s ease;
}

.amount input:focus {
  box-shadow: 0 0 8px #ff6f61;
  outline: none;
}

</style>

<script>
  function toggleQRCode() {
    let isPayable = document.getElementById('is_payable').value === 'payable';

    document.getElementById('qrCodeField').style.display = isPayable ? 'block' : 'none';
    document.getElementById('amountField').style.display = isPayable ? 'block' : 'none';
  }
</script>


</body>
</html>

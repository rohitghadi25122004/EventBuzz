<?php



if (isset($_POST["btnSubmit"])) {
    // Database Connection
    $conn = new mysqli("localhost", "root", "", "event_management");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $event_id = intval($_POST['event_id']);
    $rating = intval($_POST['rating']);
    $comments = $_POST['comments'];

    // Validate all fields
    if (!empty($name) && !empty($email) && !empty($event_id) && !empty($rating) && !empty($comments)) {
        // Use prepared statement
        $sql = "INSERT INTO event_feedback (event_id, name, email, rating, comments) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issis", $event_id, $name, $email, $rating, $comments);

        if ($stmt->execute()) {
            echo "<script>alert('Thank you for your feedback!');</script>";
        } else {
            echo "<script>alert('Error: " . $stmt->error . "');</script>";
        }

        $stmt->close();
    } else {
        echo "<script>alert('Please fill all fields!');</script>";
    }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Feedback</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="style.css">
    <style> 
        body {
            /* background: linear-gradient(135deg,rgb(222, 212, 211), #ffcc00); */
            color: #333;
            justify-content: center;
            min-height: 100vh;
            margin-top:180px;
          
        
        }
        .form-container {
            margin-left:380px;
            width: 600px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .form-container h2 {
            text-align: center;
            color: #ff6f61;
        }
        .form-container button {
            width: 200px; 
            padding: 15px 20px; 
            background: #ff6f61;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16x;
            margin:10px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
    
        .form-container button:hover {
            background-color: #ffcc00; 
            padding: 10x 15px; 
            font-size: 18px;
            border-radius: 8px;
            transition: all 0.3s ease-in-out;
            transform: scale(1.1);
        }
       
     
    </style>
</head>


<body>
    <?php include 'header.php'; ?>
    <div class="form-container">
        <h2>Event Feedback Form</h2>
        <form id="feedbackForm" method="post">
            <div class="mb-3">
                <label class="form-label">Name:</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email:</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="eventName" class="form-label">Event Name:</label>
                <select class="form-select" id="eventName" name="event_id" required>
    <option value="" disabled selected>Select Event</option>
    <?php
        $conn = new mysqli("localhost", "root", "", "event_management");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Corrected query using INNER JOIN
        $sql = "SELECT distinct e.event_id, e.name 
                FROM events e
                INNER JOIN bookings b ON e.name = b.event_name";

        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            echo "<option value='" . $row['event_id'] . "'>" . $row['name'] . "</option>";
        }

        $conn->close();
    ?>
</select>

            </div>
            <div class="mb-3">
                <label class="form-label">Rating (1-5):</label>
                <select name="rating" class="form-select">
                    <option value="1">⭐</option>
                    <option value="2">⭐⭐</option>
                    <option value="3">⭐⭐⭐</option>
                    <option value="4">⭐⭐⭐⭐</option>
                    <option value="5">⭐⭐⭐⭐⭐</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Comments:</label>
                <textarea name="comments" class="form-control" rows="3"></textarea>
            </div>
            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-center flex-wrap gap-4">
                    <button type="submit" name="btnSubmit" >Submit</button>
                    <button type="reset" name="btnCancel" >Cancel</button>
                </div>
            </div>
          

          
             
        </form>
        <div id="feedbackResponse" class="mt-3"></div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
require 'session_init.php';
require 'db.php';

$errorMessage = "";
$successMessage = "";
$bookings = []; // Initialize to prevent warnings

// Fetch bookings
try {
    $stmt = $conn->query("SELECT 
    MIN(b.booking_id) AS id, 
    b.event_name, 
    u.full_name AS user_name,
    e.start_date, 
    e.end_date, 
    e.location 
FROM bookings b 
JOIN users u ON b.user_id = u.id  
LEFT JOIN events e ON b.event_name = e.name
GROUP BY b.event_name, u.full_name, e.start_date, e.end_date, e.location;
");

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching bookings: " . $e->getMessage();
}

// Handle add/update booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_booking'])) {
        $event_name = $_POST['event_name'];
        $user_id = $_POST['user_id'];

        if (!empty($event_name) && !empty($user_id)) {
            try {
                $stmt = $conn->prepare("INSERT INTO bookings (event_name, user_id) VALUES (:event_name, :user_id)");
                $stmt->bindParam(':event_name', $event_name);
                $stmt->bindParam(':user_id', $user_id);

                if ($stmt->execute()) {
                    $_SESSION['success'] = "Booking added successfully!";
                } else {
                    $_SESSION['error'] = "Failed to add booking.";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "All fields are required!";
        }
        header("Location: managebookings.php");
        exit;
    }

    if (isset($_POST['update_booking'])) {
        $booking_id = $_POST['booking_id'];
        $event_name = $_POST['event_name'];

        if (!empty($booking_id) && !empty($event_name)) {
            try {
                $stmt = $conn->prepare("UPDATE bookings SET event_name = :event_name WHERE booking_id = :id");
                $stmt->bindParam(':event_name', $event_name);
                $stmt->bindParam(':id', $booking_id);

                if ($stmt->execute()) {
                    $_SESSION['success'] = "Booking updated successfully!";
                } else {
                    $_SESSION['error'] = "Failed to update booking.";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "All fields are required!";
        }
        header("Location: managebookings.php");
        exit;
    }
}

// Handle delete booking
if (isset($_GET['delete'])) {
    $booking_id = $_GET['delete'];

    try {
        $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = :id");
        $stmt->bindParam(':id', $booking_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Booking deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete booking.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header("Location: managebookings.php");
    exit;
}

// Fetch event names
$events = [];
try {
    $stmt = $conn->query("SELECT  name FROM events");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error loading events.";
}

// Fetch users
$users = [];
try {
    $stmt = $conn->query("SELECT  id, full_name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error loading users.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <?php include 'header2.php'; ?>

    <style>
        body { text-align: center; }
        .container { max-width: 900px; margin: 20px auto; padding: 20px; background: rgba(255, 255, 255, 0.9); border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #0071fb; color: white; }
        .btn { padding: 8px 12px; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .btn-edit { background: #ffcc00; }
        .btn-delete { background: #ff6f61; }
        .btn-add { background: #0071fb; }
        .modal { display: none; position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%); width: 50%; background: white; padding: 20px; border-radius: 10px; }
    </style>
</head>
<body>
<div class="flex">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-200 min-h-screen fixed">
    <div class="p-4 text-gray-700 text-lg font-semibold">Event Management System | Admin Panel</div>
        <ul class="mt-4">
            <li class="px-4 py-2 hover:bg-gray-300"><a href="dashboard.php" class="flex items-center"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="events.php" class="flex items-center"><i class="fas fa-calendar-alt mr-2"></i> Events</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="manageusers.php" class="flex items-center"><i class="fas fa-users mr-2"></i> Manage Users</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="managebookings.php" class="flex items-center"><i class="fas fa-book mr-2"></i> Manage Bookings</a></li>
        </ul>
    </div>


    <div class="container ml-64">
    <h2>Manage Bookings</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <p style="color: green;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></p>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <p style="color: red;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <button class="btn btn-add" onclick="document.getElementById('addModal').style.display='block'">Add Booking</button>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Event Name</th>
                <th>User Name</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Location</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $booking): ?>
        <tr>
            <td><?= $booking['id'] ?></td>
            <td><?= $booking['event_name'] ?></td>
            <td><?= $booking['user_name'] ?></td>
            <td><?= $booking['start_date'] ?></td>
            <td><?= $booking['end_date'] ?></td>
            <td><?= $booking['location'] ?></td>
            <td>
                <button class="btn btn-edit" onclick="editBooking(<?= $booking['id'] ?>, '<?= $booking['event_name'] ?>')">Edit</button>
                <a href="managebookings.php?delete=<?= $booking['id'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this booking?');">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Booking Modal -->
<div id="addModal" class="modal">
    <form action="managebookings.php" method="POST">
        <h3 id="modalTitle">Add Booking</h3>
        <input type="hidden" name="booking_id" id="booking_id">
        <label>Event:</label>
        <select name="event_name" required>
            <?php foreach ($events as $event) echo "<option value='{$event['name']}'>{$event['name']}</option>"; ?>
        </select>
        <label>User:</label>
        <select name="user_id" required>
            <?php foreach ($users as $user) echo "<option value='{$user['id']}'>{$user['full_name']}</option>"; ?>
        </select>
        <button type="submit" name="add_booking">Save</button>
    </form>
</div>

</div>
<script>
function editBooking(id, event_name) {
    document.getElementById('addModal').style.display = 'block';
    document.getElementById('modalTitle').innerText = "Edit Booking";
    document.querySelector("[name='booking_id']").value = id;
    document.querySelector("[name='event_name']").value = event_name;
}
</script>

<?php include 'footer.php'; ?>
</body>
</html>

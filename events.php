<?php
require 'db.php'; // Ensure this sets up $conn as a PDO instance
require 'header2.php'; // Include header

// Handle event deletion
if (isset($_GET['delete'])) {
    $event_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM events WHERE event_id = :event_id");
    $stmt->bindParam(':event_id', $event_id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        echo "<script>alert('Event deleted successfully!'); window.location.href='events.php';</script>";
    } else {
        echo "<script>alert('Failed to delete event.');</script>";
    }
}

// Fetch all events
$stmt = $conn->prepare("SELECT event_id, name, description, start_date, end_date, time, location, image FROM events ORDER BY start_date ASC");
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #ff6f61, #ffcc00, #0071fb);
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }
        h1 { color: #333; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #0071fb;
            color: white;
        }
        tr:hover { background: #f1f1f1; }
        img {
            height: 50px;
            width: 50px;
            border-radius: 5px;
        }
        .btn {
            padding: 8px 12px;
            border: none;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn-edit { background: #ffcc00; }
        .btn-delete { background: #ff6f61; }
        .btn-add { background: #0071fb; }
        .btn-logout {
            background: #ff3b30;
            padding: 10px 15px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 5px;
            margin-top: 10px;
        }
        .modal {
            display: none;
            position: fixed;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 50%;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.3);
        }
        .error-message {
            color: red;
            font-weight: bold;
            margin-top: 10px;
        }
    </style>
</head>
<body class="bg-gray-100">

<div class="flex">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-200 min-h-screen">
        <div class="p-4 text-gray-700 text-lg font-semibold">Event Management System | Admin Panel</div>
        <ul class="mt-4">
            <li class="px-4 py-2 hover:bg-gray-300"><a href="dashboard.php" class="flex items-center"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="events.php" class="flex items-center"><i class="fas fa-calendar-alt mr-2"></i> Events</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="manageusers.php" class="flex items-center"><i class="fas fa-users mr-2"></i> Manage Users</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="managebookings.php" class="flex items-center"><i class="fas fa-book mr-2"></i> Manage Bookings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="flex-1 p-6">
        <div class="container">
            <h1>Manage Events</h1>
            
            <a href="logout.php" class="btn btn-logout">Logout</a>

            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Event Name</th>
                        <th>Description</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event) : ?>
                        <tr>
                            <td><img src="<?= $event['image'] ?>" alt="Event Image"></td>
                            <td><?= htmlspecialchars($event['name']) ?></td>
                            <td><?= htmlspecialchars(substr($event['description'], 0, 50)) ?>...</td>
                            <td><?= $event['start_date'] ?></td>
                            <td><?= $event['end_date'] ?></td>
                            <td><?= $event['time'] ?></td>
                            <td><?= htmlspecialchars($event['location']) ?></td>
                            <td>
                                <a href="?delete=<?= $event['event_id'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this event?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Hidden Modal for Future Use -->
            <div class="modal" id="eventModal">
                <h2>Edit Event</h2>
                <p>Form content here...</p>
                <button onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    function closeModal() {
        document.getElementById('eventModal').style.display = 'none';
    }
</script>

<?php require 'footer.php'; ?>

</body>
</html>

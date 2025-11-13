<?php
require 'db.php'; // Ensure this file sets up $conn as a PDO connection

try {
    // Fetch event count
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM events");
    $stmt->execute();
    $event_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Fetch user count
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM users");
    $stmt->execute();
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Fetch total bookings
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM bookings");
    $stmt->execute();
    $total_booking = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>


<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management System | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <?php include 'header2.php'; ?>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-100">
    <div class="flex">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-200 min-h-screen">
            <div class="p-4 text-gray-700 text-lg font-semibold">Event Management System | Admin Panel</div>
            <ul class="mt-4">
                <li class="px-4 py-2 hover:bg-gray-300"><a href="#" class="flex items-center"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a></li>
                <li class="px-4 py-2 hover:bg-gray-300"><a href="events.php" class="flex items-center"><i class="fas fa-calendar-alt mr-2"></i> Events</a></li>
                <li class="px-4 py-2 hover:bg-gray-300"><a href="manageusers.php" class="flex items-center"><i class="fas fa-users mr-2"></i> Manage Users</a></li>
                <li class="px-4 py-2 hover:bg-gray-300"><a href="managebookings.php" class="flex items-center"><i class="fas fa-book mr-2"></i> Manage Bookings</a></li>
            </ul>
        </div>
        <!-- Main Content -->
        <div class="flex-1 p-6">
            <h1 class="text-3xl font-bold mb-6">Dashboard</h1>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Dynamic Cards -->
                <div class="bg-yellow-500 text-white p-4 rounded-lg shadow-md">
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-4xl mr-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold"><?php echo $event_count; ?></h2>
                            <p>Total Events</p>
                        </div>
                    </div>
                </div>
                <div class="bg-red-500 text-white p-4 rounded-lg shadow-md">
                    <div class="flex items-center">
                        <i class="fas fa-users text-4xl mr-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold"><?php echo $user_count; ?></h2>
                            <p>Total Registered Users</p>
                        </div>
                    </div>
                </div>
                <div class="bg-yellow-500 text-white p-4 rounded-lg shadow-md">
                    <div class="flex items-center">
                        <i class="fas fa-book text-4xl mr-4"></i>
                        <div>
                            <h2 class="text-2xl font-bold"><?php echo $total_booking; ?></h2>
                            <p>Total Bookings</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>


<?php
require 'db.php';
// require 'session_init.php'; // Ensure session is started


$searchQuery = "";
$events = [];

if (isset($_GET['query']) && !empty($_GET['query'])) {
    $searchQuery = htmlspecialchars($_GET['query']); // Sanitize input
    try {
        // Fetch matching events from the database
        $stmt = $conn->prepare("SELECT name, description, start_date, time, location, image 
                                FROM events 
                                WHERE name LIKE :query OR description LIKE :query 
                                ORDER BY start_date ASC");
        $stmt->execute([':query' => "%$searchQuery%"]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<script>alert('Error fetching events: " . addslashes($e->getMessage()) . "');</script>";
        exit;
    }
} else {
    // Fetch all available events
    try {
        $stmt = $conn->query("SELECT name, description, start_date, time, location, image FROM events ORDER BY start_date ASC");
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<script>alert('Error fetching events: " . addslashes($e->getMessage()) . "');</script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discover Events - LocalBuzzz</title>
    <link rel="stylesheet" href="style.css">
    <?php include 'header.php'; ?>

    <style>
        body {
            /* background: linear-gradient(135deg, #ff6f61, #ffcc00); */
            background:white
            color: #333;
            justify-content: center;
            align-items: center;
            margin-top: 80px;
        }
        
        .main-content {
            margin: 40px auto;
            max-width: 1000px;
        }

        .search-bar {
            text-align: center;
            margin-bottom: 20px;
        }

        .search-bar input {
            padding: 10px;
            width: 300px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }

        .search-bar button {
            padding: 10px 15px;
            background: #ff6f61;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .search-bar button:hover {
            background-color: #ffcc00;
        }

        .event-cards {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }

        .event-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 280px;
        }

        .event-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
        }

        .event-card h3 {
            color: #ff6f61;
            margin-top: 10px;
        }

        .event-card p {
            font-size: 14px;
            color: #333;
        }

        .event-card .btn {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 12px;
            background: #ff6f61;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .event-card .btn:hover {
            background-color: #ffcc00;
        }

    </style>
</head>
<body>

<div class="main-content">
    <br>
    <h2 style="text-align: center; color: #ff6f61;">Discover Events</h2>

    <!-- Search Bar -->
    <div class="search-bar">
        <form action="frmdiscoverevent.php" method="GET">
            <input type="text" name="query" placeholder="Search events..." value="<?= htmlspecialchars($searchQuery) ?>" required>
            <button type="submit">Search</button>
        </form>
    </div>

    <!-- Event Listing -->
    <section class="event-list">
        <div class="event-cards">
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): ?>
                    <div class="event-card">
                        <img src="<?= htmlspecialchars($event['image']) ?>" alt="Event Image">
                        <h3><?= htmlspecialchars($event['name']) ?></h3>
                        <p>
                            Date: <?= htmlspecialchars($event['start_date']) ?><br>
                            Time: <?= htmlspecialchars($event['time']) ?><br>
                            Location: <?= htmlspecialchars($event['location']) ?>
                        </p>
                        <a href="book2.php?event=<?php echo urlencode($event['name']); ?>" class="btn btn-outline-primary w-100">Register Now</a>
                        </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: red; font-weight: bold;">No events found.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

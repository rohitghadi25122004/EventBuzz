<?php
require 'db.php';

if (isset($_GET['query'])) {
    $query = htmlspecialchars($_GET['query']); // Sanitize input

    try {
        // Fetch matching events from the database
        $stmt = $conn->prepare("SELECT name, description, start_date, time, location, image 
                                FROM events 
                                WHERE name LIKE :query OR description LIKE :query 
                                ORDER BY start_date ASC");
        $stmt->execute([':query' => "%$query%"]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
        exit;
    }
} else {
    echo "No search query provided.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<style>
     body {
      /* background: linear-gradient(135deg, #ff6f61, #ffcc00); */
      background:white
      color: #333;
      justify-content: center;
      align-items: center;
      margin-top:80px;
  
  
    }
    .main-content {
        margin-top:40px;
        margin-bottom:70px;
   
    }
</style>
<body>
<header>
    <nav class="navbar">
        <div class="logo">LocalBuzzz</div>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="frmdiscoverevent.php">Discover Events</a></li>
            </ul>
    </nav>
</header>
<div class="main-content">
<section class="search-results">
        <script>
            alert("<?php echo count($events); ?> event(s) found for '<?php echo addslashes($query); ?>'.");
        </script>
    <div class="event-cards">
        <?php if (!empty($events)): ?>
            <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="Event Image">
                    <h3><?php echo htmlspecialchars($event['name']); ?></h3>
                    <p>
                        Date: <?php echo htmlspecialchars($event['start_date']); ?><br>
                        Time: <?php echo htmlspecialchars($event['time']); ?><br>
                        Location: <?php echo htmlspecialchars($event['location']); ?>
                    </p>
                    <a href="book2.php?event=<?php echo urlencode($event['name']); ?>" class="btn btn-primary w-100">Register Now</a>
                    </div>
            <?php endforeach; ?>
        <?php else: ?>
            <script>
                alert("No events found for '<?php echo addslashes($query); ?>'.");
            </script>
            <p>No events found matching your search query.</p>
        <?php endif; ?>
    </div>
</section>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
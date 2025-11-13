<?php
// Start session and include database connection
session_start();
require 'db.php'; // Make sure db.php contains MySQLi connection ($conn)

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LocalBuzzz - Event Management</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<header>
    <nav class="navbar">
        <div class="logo">LocalBuzzz</div>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="frmdiscoverevent.php">Discover Events</a></li>
            <li><a href="frmcreate_event.php">Create Event</a></li>
            <li><a href="frmbook_event.php">Book Event</a></li>
            <li><a href="frmFeedback.php">Feedback</a></li>
        </ul>
        <div class="search-bar">
            <form action="search_event.php" method="GET">
                <input type="text" name="query" placeholder="Search events..." required>
                <button type="submit">Search</button>
            </form>
        </div>

        <h1 class="welcome-message">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="logout.php">
                <button class="login-btn">Logout</button>
            </a>
        <?php else: ?>
            <a href="register.php">
                <button class="login-btn">Login/Sign Up</button>
            </a>
        <?php endif; ?>
    </nav>
</header>

<section class="hero">
    <div class="hero-content">
        <h1>Welcome to LocalBuzzz</h1>
        <p>Your gateway to the best events in town!</p>
        <a href="book_event2.php">
            <button class="explore-btn">Explore Events</button>
        </a>
    </div>
</section>
<?php

require 'db.php';

try {
    // Fetch events from the database
    $stmt = $conn->prepare("SELECT name, description, start_date, time, location, image FROM events ORDER BY start_date ASC LIMIT 30");
    $stmt->execute();

    // ✅ Correct way to check if rows exist in PDO
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

?>

<!-- Bootstrap CSS (Include if not already present) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<section class="featured-events py-5">
    <h2 class="text-center mb-4">Upcoming Events</h2>

    <?php if (!empty($events)): ?>
    <div id="eventCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">

        <!-- Carousel Inner -->
        <div class="carousel-inner">

            <?php foreach (array_chunk($events, 3) as $index => $eventChunk): ?>
                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <div class="row gx-3">

                        <?php foreach ($eventChunk as $event): ?>
                            <div class="col-md-4">
                                <div class="card event-card">
                                    <img src="<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top event-image" alt="Event Image">
                                    <div class="card-body">
                                        <h4 class="card-title"><?php echo htmlspecialchars($event['name']); ?></h4>
                                        <p class="card-text">
                                            Date: <?php echo htmlspecialchars($event['start_date']); ?><br>
                                            <?php
                                            $time = new DateTime($event['time']);
                                            echo "Time: " . $time->format('h:i A') . "<br>";
                                            ?>
                                            Location: <?php echo htmlspecialchars($event['location']); ?>
                                        </p>
                                        <a href="frmbook_event.php" class="btn btn-primary w-100">Register Now</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>
            <?php endforeach; ?>

        </div>

        <!-- Custom Carousel Controls -->
        <button class="carousel-control-prev custom-arrow" type="button" data-bs-target="#eventCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next custom-arrow" type="button" data-bs-target="#eventCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>

    </div>

    <?php else: ?>
        <p class="text-center">No events available at the moment.</p>
    <?php endif; ?>
</section>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<footer>
    <div class="footer-content">
        <div class="footer-section footer-links">
            <h3>Quick Links</h3>
            <a href="AboutUs.php">About Us</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Help & Support</a>
        </div>

        <div class="footer-section social-media">
            <h3>Social Media</h3>
            <a href="https://www.facebook.com/">
                <img src="assets/fb.png" alt="Facebook">
            </a>
            <a href="https://x.com/?lang=en">
                <img src="assets/tw.png" alt="Twitter">
            </a>
            <a href="https://www.instagram.com/">
                <img src="assets/ins.png" alt="Instagram">
            </a>
        </div>

        <div class="footer-section">
            <h3>About LocalBuzzz</h3>
            <p>LocalBuzzz is your one-stop platform for discovering local events, engaging with your community, and staying updated with the latest happenings around you.</p>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2025 LocalBuzzz. All rights reserved.</p>
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>

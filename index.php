<?php
require 'session_init.php';

// Process feedback form submission
if (isset($_POST['action']) && $_POST['action'] === 'add_feedback' && isset($_SESSION['user_id'])) {
    try {
        require 'db.php'; // Include database connection
        
        // Get form data
        $event_id = intval($_POST['event_id']);
        $rating = intval($_POST['rating']);
        $comments = trim($_POST['comments']);
        
        // Get user details from session
        $user_id = $_SESSION['user_id'];
        $user_name = $_SESSION['full_name'];
        $user_email = $_SESSION['email'] ?? ''; // Use email from session if available
        
        // If email is not in session, get it from the database
        if (empty($user_email)) {
            $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && isset($user['email'])) {
                $user_email = $user['email'];
            } else {
                // Set a default or display an error
                $user_email = "unknown@example.com";
                $feedback_error = "User email could not be found.";
            }
        }
        
        // Validate input
        if (!empty($event_id) && $rating >= 1 && $rating <= 5 && !empty($comments)) {
            // Check if this user has already submitted feedback for this event
            $check_stmt = $conn->prepare("SELECT id FROM event_feedback WHERE event_id = ? AND email = ?");
            $check_stmt->execute([$event_id, $user_email]);
            $existing_feedback = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing_feedback) {
                // Update existing feedback
                $sql = "UPDATE event_feedback SET rating = ?, comments = ?, submitted_at = NOW() 
                        WHERE event_id = ? AND email = ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$rating, $comments, $event_id, $user_email]);
                $feedback_success = "Your feedback has been updated!";
            } else {
                // Insert new feedback
                $sql = "INSERT INTO event_feedback (event_id, name, email, rating, comments) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$event_id, $user_name, $user_email, $rating, $comments]);
                $feedback_success = "Thank you for your feedback!";
            }
            
            // Log activity
            $log_message = date('Y-m-d H:i:s') . " - User ID: $user_id submitted feedback for Event ID: $event_id with rating: $rating\n";
            file_put_contents("event_booking.log", $log_message, FILE_APPEND);
            
            // Refresh the page after 2 seconds to show updated feedback
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'index.php#visitedEventCarousel';
                }, 2000);
            </script>";
        } else {
            $feedback_error = "Please provide a valid rating (1-5) and comments.";
        }
    } catch (PDOException $e) {
        // Add error message
        $feedback_error = "Error: " . $e->getMessage();
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LocalBuzzz - Event Management</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <!-- Navigation Bar -->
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
     
      <?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
      <?php
?>

<?php if (isset($_SESSION['full_name'])): ?>
    <h1>Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>
<?php endif; ?>

     <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Logout Button -->
        <a href="logout.php">
        <button class="login-btn">Logout</button>
        </a>
      <?php else: ?>
        <!-- Login/Sign Up Button -->
        <a href="register.php">
          <button class="login-btn">Login/Sign Up</button>
        </a>
      <?php endif; ?>
    </nav>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-content">
      <h1>Welcome to LocalBuzzz</h1>
      <p>Your gateway to the best events in town!</p>
      <a href="#">
        <button class="explore-btn">Explore Events</button>
      </a>
    </div>
  </section>
  <?php

require 'db.php';

try {
    // Fetch only upcoming events (events that have not ended yet)
    $stmt = $conn->prepare("  
        SELECT name, description, start_date, end_date, time, location, image 
        FROM events 
        WHERE CONCAT(end_date, ' ', time) >= NOW() 
        ORDER BY start_date ASC 
        LIMIT 30");
    $stmt->execute();

    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

?>

<!-- Bootstrap CSS (Include if not already present) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<section class="featured-events py-5">
    <h2 class="text-center mb-4 text-primary">Upcoming Events</h2>

    <?php if (!empty($events)): ?>
    <div id="eventCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">

        <!-- Carousel Inner -->
        <div class="carousel-inner">

            <?php foreach (array_chunk($events, 3) as $index => $eventChunk): ?>
                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <div class="row gx-3 justify-content-center">

                        <?php foreach ($eventChunk as $event): ?>
                            <div class="col-md-4">
                                <div class="card event-card">
                                    <div class="event-image-wrapper">
                                        <img src="<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top event-image" alt="Event Image">
                                    </div>
                                    <div class="card-body">
                                        <h4 class="card-title text-dark"><?php echo htmlspecialchars($event['name']); ?></h4>
                                        <p class="card-text text-muted">
                                            <strong>Date:</strong> <?php echo htmlspecialchars($event['start_date']); ?> - <?php echo htmlspecialchars($event['end_date']); ?><br>
                                            <?php
                                            $time = new DateTime($event['time']);
                                            echo "<strong>Time:</strong> " . $time->format('h:i A') . "<br>";
                                            ?>
                                            <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?>
                                        </p>
                                        <a href="book2.php?event=<?php echo urlencode($event['name']); ?>" class="btn btn-outline-primary w-100">Register Now</a>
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
        <p class="text-center text-danger">No upcoming events available.</p>
    <?php endif; ?>
</section>


<!-- Custom Styles -->
<style>
    /* General Carousel Styling */
    .featured-events {
        background: #f8f9fa;
        color: #212529;
    }

    /* Carousel and Card Styling */
    #eventCarousel {
        max-width: 1200px;
        margin: auto;
    }

    .event-card {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        border-radius: 12px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        overflow: hidden;
        background: #fff;
    }

    /* Hover Effect: Zoom in and subtle glow */
    .event-card:hover {
        transform: scale(1.04);
        box-shadow: 0 6px 18px rgba(0, 123, 255, 0.2);
    }

    .event-image-wrapper {
        overflow: hidden;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }

    .event-image {
        width: 100%;
        height: 250px;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .event-card:hover .event-image {
        transform: scale(1.08);
    }

    .card-body {
        padding: 18px;
    }

    .card-title {
        font-size: 20px;
        font-weight: bold;
        color: #007bff;
    }

    .card-text {
        font-size: 14px;
        color: #555;
    }

    .event-image {
    width: 100%;
    height: 180px;  /* Set a fixed height */
    object-fit: cover;  /* Ensures images maintain aspect ratio */
}

.event-card {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.card-body {
    flex-grow: 1;  /* Ensures equal height for text sections */
}

    /* Custom Carousel Control Styling */
    .custom-arrow {
        width: 5%;
        filter: invert(0.5);
    }

    .custom-arrow:hover {
        filter: brightness(1.2);
    }

    /* Responsive Design */
    @media (max-width: 992px) {
        .event-card {
            margin-bottom: 20px;
        }

        #eventCarousel .carousel-item .row {
            flex-direction: column;
        }
    }

</style>

<!-- Bootstrap JS (Include if not already present) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php
require 'db.php'; // Ensure database connection is included

$sql = "
    SELECT 
        e.event_id, 
        e.name, 
        e.start_date, 
        e.end_date, 
        e.time, 
        e.location, 
        e.image,
        e.is_payable,
        e.amount,
        e.is_bookable,
        COALESCE(CAST(AVG(f.rating) AS DECIMAL(10,1)), 0.0) AS avg_rating,
        COUNT(f.id) AS rating_count,
        GROUP_CONCAT(DISTINCT CONCAT(f.name, ': ', f.comments) ORDER BY f.submitted_at DESC SEPARATOR ' || ') AS comments
    FROM events e
    LEFT JOIN event_feedback f ON e.event_id = f.event_id
    WHERE CONCAT(e.end_date, ' ', e.time) < NOW()
    GROUP BY e.event_id, e.name, e.start_date, e.end_date, e.time, e.location, e.image, e.is_payable, e.amount, e.is_bookable
    ORDER BY e.end_date DESC
    LIMIT 30
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$visitedEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Visited Events Section -->
<section class="visited-events py-5">
    <h2 class="text-center mb-4 text-success">Visited Events</h2>

    <?php if (!empty($visitedEvents)): ?>
        <!-- Show list on small screens -->
        <div class="d-block d-md-none">
            <ul class="list-group">
                <?php foreach ($visitedEvents as $event): ?>
                    <li class="list-group-item">
                        <strong><?php echo htmlspecialchars($event['name']); ?></strong><br>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($event['start_date']); ?> - <?php echo htmlspecialchars($event['end_date']); ?>
                        </small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Show carousel on larger screens -->
        <div id="visitedEventCarousel" class="carousel slide d-none d-md-block" data-bs-ride="carousel" data-bs-interval="5000">
            <div class="carousel-inner">
                <?php foreach (array_chunk($visitedEvents, 3) as $index => $eventChunk): ?>
                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                        <div class="row gx-3 justify-content-center">
                            <?php foreach ($eventChunk as $event): ?>
                                <div class="col-md-4">
                                    <div class="card event-card">
                                        <div class="event-image-wrapper">
                                            <img src="<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top event-image" alt="Event Image">
                                        </div>
                                        <div class="card-body">
    <h4 class="card-title text-dark"><?php echo htmlspecialchars($event['name']); ?></h4>
    <p class="card-text text-muted">
        <strong>Date:</strong> <?php echo htmlspecialchars($event['start_date']); ?> - <?php echo htmlspecialchars($event['end_date']); ?><br>
        <?php
        $time = new DateTime($event['time']);
        echo "<strong>Time:</strong> " . $time->format('h:i A') . "<br>";
        ?>
        <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?>
        <?php if ($event['is_payable'] === 'payable' && !empty($event['amount'])): ?>
            <br><strong>Price:</strong> ₹<?php echo number_format($event['amount'], 2); ?>
        <?php endif; ?>
    </p>

    <!-- Display Rating -->
    <p class="card-text text-muted">
        <strong>Rating:</strong> 
        <?php
        // Format the average rating to one decimal place
        $avg_rating_display = number_format($event['avg_rating'], 1);
        // Use the unrounded value for stars
        $avg_rating = floatval($event['avg_rating']);
        // Get rating count
        $rating_count = intval($event['rating_count']);
        
        // Display the numerical rating with count
        echo "<span class='ms-1'>" . $avg_rating_display . "/5.0</span> ";
        if ($rating_count > 0) {
            echo "<small>(" . $rating_count . " " . ($rating_count == 1 ? "rating" : "ratings") . ")</small> ";
        } else {
            echo "<small>(No ratings yet)</small> ";
        }
        
        // Display stars based on rating
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $avg_rating) {
                echo "⭐"; // Full star
            } elseif ($i - 0.5 <= $avg_rating) {
                echo "⭐"; // Show full star if rating is at least half-way
            } else {
                echo "☆"; // Empty star
            }
        }
        ?>
    </p>

    <!-- Display Comments -->
    <p class="card-text text-muted">
        <strong>Comments:</strong><br>
        <?php
        if (!empty($event['comments'])) {
            $comments = explode(' || ', $event['comments']); // Split comments
            foreach ($comments as $i => $comment) {
                if ($i >= 3) { // Show only first 3 comments
                    echo "<small class='text-muted'>+" . (count($comments) - 3) . " more comments</small>";
                    break;
                }
                echo "🗨️ " . htmlspecialchars($comment) . "<br>";
            }
        } else {
            echo "<span class='text-muted'>No comments available.</span>";
        }
        ?>
    </p>
    
    <!-- Add inline feedback form for logged-in users -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="mt-3 pt-2 border-top">
        <?php if (isset($feedback_success) && $_POST['event_id'] == $event['event_id']): ?>
            <div class="alert alert-success"><?php echo $feedback_success; ?></div>
        <?php elseif (isset($feedback_error) && $_POST['event_id'] == $event['event_id']): ?>
            <div class="alert alert-danger"><?php echo $feedback_error; ?></div>
        <?php endif; ?>
        
        <form method="post" action="" class="quick-feedback-form">
            <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
            <input type="hidden" name="action" value="add_feedback">
            <div class="mb-2">
                <label class="form-label small">Your Rating:</label>
                <select name="rating" class="form-select form-select-sm">
                    <option value="1">⭐</option>
                    <option value="2">⭐⭐</option>
                    <option value="3">⭐⭐⭐</option>
                    <option value="4">⭐⭐⭐⭐</option>
                    <option value="5" selected>⭐⭐⭐⭐⭐</option>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label small">Your Comment:</label>
                <textarea name="comments" class="form-control form-control-sm" rows="2" required></textarea>
            </div>
            <button type="submit" class="btn btn-sm btn-primary w-100">Submit Feedback</button>
        </form>
    </div>
    <?php endif; ?>
</div>


                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Carousel Controls -->
            <button class="carousel-control-prev custom-arrow" type="button" data-bs-target="#visitedEventCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next custom-arrow" type="button" data-bs-target="#visitedEventCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    <?php else: ?>
        <p class="text-center text-danger">No visited events available.</p>
    <?php endif; ?>
</section>


  <!-- Newsletter Section -->
  <section class="newsletter">
    <h2>Stay Updated!</h2>
    <p>Subscribe to our newsletter for the latest events and updates.</p>
    <form>
      <input type="email" placeholder="Enter your email">
      <button>Subscribe</button>
    </form>
  </section>
<!-- Footer -->
<footer>
    <style>
        /* Footer Global Styling */
        footer {
            width: 100%;
            background: linear-gradient(to right, #00093c, #2d0b00);
            color: #fff;
            padding: 30px 20px 15px; /* Reduced Padding */
            border-top-left-radius: 125px;
            font-family: 'Poppins', sans-serif;
            line-height: 1.4; /* Reduced Line Height */
        }

        /* Footer Content Layout */
        .footer-content {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 Vertical Sections */
            gap: 20px; /* Reduced Gap */
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Footer Sections */
        .footer-section {
            display: flex;
            flex-direction: column;
        }

        .footer-section h3 {
            margin-bottom: 10px; /* Reduced Space */
            font-size: 16px; /* Smaller Title */
            color: #2fd7aa; /* Section Title Color */
        }

        /* Footer Links WStyling */
        .footer-links a {
            color: white;
            text-decoration: none;
            margin-bottom: 3px; /* Reduced Space Between Links */
            font-size: 14px; /* Smaller Link Text */
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #2fd7aa;
        }

        /* Social Media Icons */
        .social-media a img {
            width: 30px; /* Smaller Icon */
            height: 30px;
            border-radius: 50%;
            margin-right: 5px; /* Reduced Space */
            transition: transform 0.3s ease;
        }

        .social-media a:hover img {
            transform: scale(1.1);
        }

        /* Footer Bottom Text */
        .footer-bottom {
            text-align: center;
            margin-top: 20px; /* Reduced Space */
            font-size: 12px; /* Smaller Font */
            border-top: 1px solid #767676;
            padding-top: 8px; /* Reduced Padding */
        }

        /* Underline Animation */
        .footer-links a::after {
            content: "";
            display: block;
            width: 0;
            height: 2px;
            background: #2fd7aa;
            transition: width 0.3s ease-in-out;
        }

        .footer-links a:hover::after {
            width: 100%;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .footer-content {
                grid-template-columns: 1fr; /* Stack sections vertically */
                text-align: center;
            }

            .social-media a img {
                margin: 3px; /* Adjust spacing */
            }
        }
    </style>

    <!-- Footer Content -->
    <div class="footer-content">

        <!-- Quick Links Section -->
        <div class="footer-section footer-links">
            <h3>Quick Links</h3>
            <a href="AboutUs.php">About Us</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Help & Support</a>
        </div>

        <!-- Social Media Section -->
        <div class="footer-section social-media">
            <h3>Social Media</h3>
            <a href="https://www.facebook.com/">
                <img src="aseets/fb.png" alt="Facebook">
            </a>
            <a href="https://x.com/?lang=en&mx=2">
                <img src="aseets/tw.png" alt="Twitter">
            </a>
            <a href="https://www.instagram.com/">
                <img src="aseets/ins.png" alt="Instagram">
            </a>
        </div>

        <!-- About Us Section -->
        <div class="footer-section">
            <h3>About LocalBuzzz</h3>
            <p>LocalBuzzz is your one-stop platform for discovering local events, engaging with your community, and staying updated with the latest happenings around you.</p>
        </div>

    </div>

    <!-- Footer Bottom Section -->
    <div class="footer-bottom">
        <p>&copy; 2025 LocalBuzzz. All rights reserved.</p>
    </div>
</footer>



  <script src="script.js"></script>
</body>
</html>
